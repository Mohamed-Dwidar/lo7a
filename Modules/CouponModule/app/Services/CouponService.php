<?php

namespace Modules\CouponModule\app\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\CouponModule\app\Models\Coupon;
use Modules\CouponModule\app\Repositories\CouponRepository;
use Modules\CouponModule\app\Repositories\CouponUsageRepository;
use Modules\StudentModule\app\Models\Student;

/**
 * Coupons. Base = the order's print + extras subtotal (no delivery).
 * Percent: value % of the base, capped by max_discount (null = no cap). Fixed: value, never more than the base.
 * Valid when: active, not deleted, today within starts_at .. expires_at (whole days), total uses < usage_limit,
 * the student's uses < per_student_limit, first_order_only -> the student has no first order (students.first_order_id),
 * base >= min_order_amount.
 *
 * Order hooks (called by OrderModule: OrderPricingService / OrderService):
 *  - check(): on the order screen, the discount or the reason it is refused
 *  - redeem(): once the order is created: re-checks with the coupon row locked and stores the use
 *  - releaseForOrder(): the order is cancelled: its use is deleted, so it no longer counts
 *  - restoreForOrder(): an admin reopens the cancelled order: its use is stored again, without any check
 *  - updateForOrder(): an admin fixed the order's pages: its use gets the new base / discount
 * A coupon and the referral discount never go together: with a coupon, ReferralService::refereeDiscount(..., true) is 0
 * (show messages.coupons.referral_removed when the student had that discount).
 * Once a coupon has uses, its code, type and value are locked (lockedFields()).
 */
class CouponService
{
    // changed only while the coupon has no uses
    const LOCKED_FIELDS = ['code', 'type', 'value'];

    private $couponRepository;

    private $usageRepository;

    public function __construct(CouponRepository $couponRepository, CouponUsageRepository $usageRepository)
    {
        $this->couponRepository = $couponRepository;
        $this->usageRepository = $usageRepository;
    }

    public function normalizeCode(?string $code): string
    {
        return Str::upper(trim((string) $code));
    }

    /* ---------------- order hooks ---------------- */

    /**
     * Can this student use the code on an order with this base?
     * ['coupon' => Coupon, 'discount' => float, 'error' => null] or ['coupon' => ?Coupon, 'discount' => 0.0, 'error' => message].
     * $orderId: the order being redeemed, if it already exists (it may already be the student's first order).
     */
    public function check(Student $student, string $code, float $base, ?int $orderId = null): array
    {
        return $this->validate($this->couponRepository->findByCode($this->normalizeCode($code)), $student, $base, $orderId);
    }

    /**
     * Stores the use of the code by this order and returns its discount. Re-checks everything inside a transaction with the
     * coupon row locked, so two orders can't take its last use. A ValidationException (key `coupon`) when it is refused.
     * Called again for the same order: the stored discount (nothing new is stored).
     */
    public function redeem(Student $student, string $code, int $orderId, float $base): float
    {
        return DB::transaction(function () use ($student, $code, $orderId, $base) {
            $coupon = $this->couponRepository->findByCodeLocked($this->normalizeCode($code));

            $existing = $this->usageRepository->findForOrder($orderId);
            if ($existing && $coupon && $existing->coupon_id === $coupon->id) {
                return (float) $existing->discount;
            }

            $result = $this->validate($coupon, $student, $base, $orderId);
            if ($result['error'] !== null) {
                throw ValidationException::withMessages(['coupon' => $result['error']]);
            }

            $this->usageRepository->create([
                'coupon_id' => $coupon->id,
                'student_id' => $student->id,
                'order_id' => $orderId,
                'base_amount' => round($base, 2),
                'discount' => $result['discount'],
            ]);

            return $result['discount'];
        });
    }

    // the order is cancelled: its use is deleted (frees it for the limits). true = there was one.
    public function releaseForOrder(int $orderId): bool
    {
        return $this->usageRepository->deleteForOrder($orderId);
    }

    /**
     * A cancelled order is opened again by an admin: its use is stored again as it was, whatever the coupon is now (expired, used
     * up, deleted …: the admin's decision). Nothing when the order already has its use.
     */
    public function restoreForOrder(int $couponId, int $studentId, int $orderId, float $base, float $discount): void
    {
        if ($this->usageRepository->findForOrder($orderId)) {
            return;
        }
        $this->usageRepository->create([
            'coupon_id' => $couponId,
            'student_id' => $studentId,
            'order_id' => $orderId,
            'base_amount' => round($base, 2),
            'discount' => round($discount, 2),
        ]);
    }

    // the order's amounts changed (a page fix); nothing when it has no use (e.g. cancelled)
    public function updateForOrder(int $orderId, float $base, float $discount): void
    {
        $this->usageRepository->updateForOrder($orderId, round($base, 2), round($discount, 2));
    }

    // the rule an order keeps of its coupon: ['type' => percent | fixed, 'rate', 'max' (null = no cap)]
    public function discountRule(Coupon $coupon): array
    {
        return [
            'type' => $coupon->type,
            'rate' => (float) $coupon->value,
            'max' => $coupon->type === Coupon::TYPE_PERCENT && $coupon->max_discount !== null ? (float) $coupon->max_discount : null,
        ];
    }

    // the rule of the coupon this order has just redeemed (the row is locked by redeem(), in the same transaction)
    public function redeemedRule(string $code): array
    {
        return $this->discountRule($this->couponRepository->findByCodeLocked($this->normalizeCode($code)));
    }

    // the discount of a valid coupon on this base
    public function discountFor(Coupon $coupon, float $base): float
    {
        if ($base <= 0) {
            return 0.0;
        }
        if ($coupon->type === Coupon::TYPE_FIXED) {
            $discount = (float) $coupon->value;
        } else {
            $discount = round($base * (float) $coupon->value / 100, 2);
            if ($coupon->max_discount !== null) {
                $discount = min($discount, (float) $coupon->max_discount);
            }
        }

        return round(max(0, min($discount, $base)), 2);
    }

    private function validate(?Coupon $coupon, Student $student, float $base, ?int $orderId): array
    {
        $error = $this->refusal($coupon, $student, $base, $orderId);

        return [
            'coupon' => $coupon,
            'discount' => $error === null ? $this->discountFor($coupon, $base) : 0.0,
            'error' => $error,
        ];
    }

    // null = valid, else the message the student sees
    private function refusal(?Coupon $coupon, Student $student, float $base, ?int $orderId): ?string
    {
        if (! $coupon) {
            return __('messages.coupons.errors.not_found');
        }
        if (! $coupon->is_active) {
            return __('messages.coupons.errors.inactive');
        }
        if ($coupon->starts_at && now()->lt($coupon->starts_at->copy()->startOfDay())) {
            return __('messages.coupons.errors.not_started', ['date' => $coupon->starts_at->format('Y-m-d')]);
        }
        if ($coupon->expires_at && now()->gt($coupon->expires_at->copy()->endOfDay())) {
            return __('messages.coupons.errors.expired', ['date' => $coupon->expires_at->format('Y-m-d')]);
        }
        if ($coupon->usage_limit !== null && $this->usageRepository->countForCoupon($coupon->id) >= $coupon->usage_limit) {
            return __('messages.coupons.errors.used_up');
        }
        if ($coupon->per_student_limit !== null && $this->usageRepository->countForStudent($coupon->id, $student->id) >= $coupon->per_student_limit) {
            return __('messages.coupons.errors.already_used');
        }
        if ($coupon->first_order_only) {
            // the order being redeemed may already be marked as the first one (ReferralService::registerFirstOrder())
            $firstOrderId = $this->couponRepository->firstOrderIdOf($student->id);
            if ($firstOrderId !== null && $firstOrderId !== $orderId) {
                return __('messages.coupons.errors.first_order_only');
            }
        }
        if ($coupon->min_order_amount !== null && round($base, 2) < (float) $coupon->min_order_amount) {
            return __('messages.coupons.errors.min_order', ['amount' => Str::money($coupon->min_order_amount)]);
        }

        return null;
    }

    /* ---------------- admin ---------------- */

    public function listQuery()
    {
        return $this->couponRepository->listQuery();
    }

    public function filterStatus($query, string $status)
    {
        return $this->couponRepository->whereStatus($query, $status, now()->toDateString());
    }

    /**
     * off (inactive) | expired | used_up | scheduled | active. $uses: the coupon's uses (usages_count from the list query).
     * Same order as CouponRepository::whereStatus().
     */
    public function status(Coupon $coupon, ?int $uses = null): string
    {
        $uses ??= $coupon->usages_count ?? $this->usageRepository->countForCoupon($coupon->id);
        $today = now()->startOfDay();

        return match (true) {
            ! $coupon->is_active => 'off',
            $coupon->expires_at && $coupon->expires_at->lt($today) => 'expired',
            $coupon->usage_limit !== null && $uses >= $coupon->usage_limit => 'used_up',
            $coupon->starts_at && $coupon->starts_at->gt($today) => 'scheduled',
            default => 'active',
        };
    }

    // "10% (max 100.00 EGP)" / "10%" / "50.00 EGP"
    public function discountText(Coupon $coupon): string
    {
        if ($coupon->type === Coupon::TYPE_FIXED) {
            return Str::money($coupon->value);
        }
        $percent = rtrim(rtrim(number_format((float) $coupon->value, 2), '0'), '.') . '%';

        return $coupon->max_discount === null ? $percent
            : __('messages.coupons.percent_max', ['percent' => $percent, 'max' => Str::money($coupon->max_discount)]);
    }

    // "12 / 100" or "12 / ∞"
    public function usesText(Coupon $coupon, ?int $uses = null): string
    {
        $uses ??= $coupon->usages_count ?? $this->usageRepository->countForCoupon($coupon->id);

        return $uses . ' / ' . ($coupon->usage_limit ?? '∞');
    }

    // "2026-12-01 → 2026-12-31" / "From 2026-12-01" / "Until 2026-12-31" / "Any time"
    public function datesText(Coupon $coupon): string
    {
        $from = $coupon->starts_at?->format('Y-m-d');
        $to = $coupon->expires_at?->format('Y-m-d');

        return match (true) {
            $from && $to => __('messages.coupons.dates.between', ['from' => $from, 'to' => $to]),
            (bool) $from => __('messages.coupons.dates.from', ['from' => $from]),
            (bool) $to => __('messages.coupons.dates.until', ['to' => $to]),
            default => __('messages.coupons.dates.any'),
        };
    }

    public function findOne($id): Coupon
    {
        return $this->couponRepository->findOrFail($id);
    }

    public function findWithTotals($id): Coupon
    {
        return $this->couponRepository->findWithTotals($id);
    }

    public function usagesOf(Coupon $coupon): Collection
    {
        return $this->usageRepository->forCoupon($coupon->id);
    }

    public function hasUsages($id): bool
    {
        return $this->usageRepository->existsForCoupon((int) $id);
    }

    // the fields that can't change on this coupon any more (null id = a new coupon: none)
    public function lockedFields($id): array
    {
        return $id !== null && $this->hasUsages($id) ? self::LOCKED_FIELDS : [];
    }

    // 5 characters (like the form's Generate button), no look-alike letters / digits (0 O 1 I), not taken (also by a deleted coupon)
    public function newCode(): string
    {
        do {
            $code = '';
            for ($i = 0; $i < 5; $i++) {
                $code .= '23456789ABCDEFGHJKLMNPQRSTUVWXYZ'[random_int(0, 31)];
            }
        } while ($this->couponRepository->codeExists($code));

        return $code;
    }

    public function create(array $data): Coupon
    {
        return $this->couponRepository->create($this->fields($data, null));
    }

    // the locked fields are dropped once the coupon has uses (the Form Request leaves them out too)
    public function update($id, array $data): Coupon
    {
        $coupon = $this->findOne($id);
        $data = array_diff_key($data, array_flip($this->lockedFields($coupon->id)));
        $coupon->fill($this->fields($data, $coupon));
        $this->couponRepository->save($coupon);

        return $coupon;
    }

    public function setActive($id, bool $active): Coupon
    {
        $coupon = $this->findOne($id);
        $coupon->is_active = $active;
        $this->couponRepository->save($coupon);

        return $coupon;
    }

    // soft: the code stays taken and its uses stay
    public function deleteOne($id): void
    {
        $this->findOne($id)->delete();
    }

    // the columns from the form data; max_discount only for percent
    private function fields(array $data, ?Coupon $coupon): array
    {
        $fields = array_intersect_key($data, array_flip(['code', 'notes', 'type', 'value', 'max_discount', 'min_order_amount',
            'first_order_only', 'usage_limit', 'per_student_limit', 'starts_at', 'expires_at', 'is_active']));
        if (array_key_exists('code', $fields)) {
            $fields['code'] = $this->normalizeCode($fields['code']);
        }
        foreach (['first_order_only', 'is_active'] as $flag) {
            if (array_key_exists($flag, $fields)) {
                $fields[$flag] = (bool) $fields[$flag];
            }
        }
        foreach (['notes', 'max_discount', 'min_order_amount', 'usage_limit', 'per_student_limit', 'starts_at', 'expires_at'] as $nullable) {
            if (array_key_exists($nullable, $fields) && ($fields[$nullable] === '' || $fields[$nullable] === null)) {
                $fields[$nullable] = null;
            }
        }
        if (($fields['type'] ?? $coupon?->type ?? Coupon::TYPE_PERCENT) !== Coupon::TYPE_PERCENT) {
            $fields['max_discount'] = null;
        }

        return $fields;
    }
}
