<?php

namespace Modules\ReferralModule\app\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\ReferralModule\app\Models\ReferralPayout;
use Modules\ReferralModule\app\Models\ReferralReward;
use Modules\ReferralModule\app\Repositories\ReferralPayoutRepository;
use Modules\ReferralModule\app\Repositories\ReferralRewardRepository;
use Modules\ReferralModule\app\Repositories\ReferrerRepository;
use Modules\SettingModule\app\Services\SettingService;
use Modules\StudentModule\app\Models\Student;
use Modules\UserModule\app\Models\User;

/**
 * Referral program. Settings (SettingService, page 'referrals'): referrals_enabled, referee_discount_type / _value / _max
 * (max only for percent), referrer_reward_type / _value, referrer_min_order_amount, balance_usable_on_orders.
 * A *_type is percent (value = % of the print subtotal) or fixed (value = an amount).
 *
 * Order hooks (called by OrderModule):
 *  - refereeDiscount(): the discount of the referee's first order (print subtotal only, not with a coupon)
 *  - registerFirstOrder(): once the order exists: marks the student's first order + the pending reward
 *  - approveForOrder(): once the order is Delivered AND Paid (the caller checks that): pending -> approved, + balance
 *  - cancelForOrder(): the order is cancelled: if it is the student's first order, first_order_id -> null and its pending
 *    reward is deleted, so the next order is the first one again (discount + reward); an approved / paid reward is never touched
 *  - updateForOrder(): an admin fixed the order's pages: its reward, while still pending, gets the new base / amount
 * "First order" = students.first_order_id, set by registerFirstOrder(); a cancelled first order does not count.
 * students.balance is the running total: + reward on approve, 0 on payout, always in the same transaction as the rows.
 * A referrer who is deleted counts as no referrer (no discount, no reward).
 */
class ReferralService
{
    const PAYOUT_METHODS = ReferralPayout::METHODS;

    private $rewardRepository;

    private $payoutRepository;

    private $referrerRepository;

    private $settingService;

    public function __construct(ReferralRewardRepository $rewardRepository, ReferralPayoutRepository $payoutRepository,
        ReferrerRepository $referrerRepository, SettingService $settingService)
    {
        $this->rewardRepository = $rewardRepository;
        $this->payoutRepository = $payoutRepository;
        $this->referrerRepository = $referrerRepository;
        $this->settingService = $settingService;
    }

    public function enabled(): bool
    {
        return (bool) $this->settingService->get('referrals_enabled');
    }

    // the program values, typed (the student page builds its texts from them)
    public function settings(): array
    {
        $max = $this->settingService->get('referee_discount_max');
        $min = $this->settingService->get('referrer_min_order_amount');

        return [
            'enabled' => $this->enabled(),
            'referee_discount_type' => $this->type('referee_discount_type'),
            'referee_discount_value' => (float) $this->settingService->get('referee_discount_value'),
            'referee_discount_max' => $max === null ? null : (float) $max,
            'referrer_reward_type' => $this->type('referrer_reward_type'),
            'referrer_reward_value' => (float) $this->settingService->get('referrer_reward_value'),
            'referrer_min_order_amount' => $min === null ? null : (float) $min,
            'balance_usable_on_orders' => (bool) $this->settingService->get('balance_usable_on_orders'),
        ];
    }

    /**
     * The referee discount of an order: 0 when the program is off, the student has no (active) referrer, already has a first
     * order, or uses a coupon. Percent: of the print subtotal (no delivery), capped by referee_discount_max (null = no cap).
     * Fixed: the value. Never more than the print subtotal.
     */
    public function refereeDiscount(Student $student, float $printSubtotal, bool $hasCoupon): float
    {
        $settings = $this->settings();
        if (! $settings['enabled'] || $hasCoupon || $printSubtotal <= 0 || $student->first_order_id !== null || ! $this->hasActiveReferrer($student)) {
            return 0.0;
        }

        if ($settings['referee_discount_type'] === ReferralReward::TYPE_FIXED) {
            $discount = $settings['referee_discount_value'];
        } else {
            $discount = round($printSubtotal * $settings['referee_discount_value'] / 100, 2);
            if ($settings['referee_discount_max'] !== null) {
                $discount = min($discount, $settings['referee_discount_max']);
            }
        }

        return round(max(0, min($discount, $printSubtotal)), 2);
    }

    // the rule an order keeps of the referee discount: ['type' => percent | fixed, 'rate', 'max' (null = no cap)]
    public function refereeDiscountRule(): array
    {
        $settings = $this->settings();
        $percent = $settings['referee_discount_type'] === ReferralReward::TYPE_PERCENT;

        return ['type' => $settings['referee_discount_type'], 'rate' => $settings['referee_discount_value'],
            'max' => $percent ? $settings['referee_discount_max'] : null];
    }

    /**
     * Called once the order is created. Only the student's first order counts (null for a later one). It is marked as the
     * first order whatever happens; the referrer gets a pending reward when the program is on, the referrer is active and
     * the print subtotal (before the referee discount, no delivery) reaches referrer_min_order_amount. The reward is a percent
     * of that subtotal or a fixed amount (referrer_reward_type); the reward row keeps its type + rate.
     */
    public function registerFirstOrder(Student $referee, int $orderId, float $printSubtotal): ?ReferralReward
    {
        return DB::transaction(function () use ($referee, $orderId, $printSubtotal) {
            $student = $this->referrerRepository->findLocked($referee->id);
            if (! $student || $student->first_order_id !== null) {
                return null;
            }
            $this->referrerRepository->setFirstOrder($student->id, $orderId);
            $referee->first_order_id = $orderId;

            $settings = $this->settings();
            $min = $settings['referrer_min_order_amount'];
            $type = $settings['referrer_reward_type'];
            $rate = $settings['referrer_reward_value'];
            $amount = round($type === ReferralReward::TYPE_FIXED ? $rate : $printSubtotal * $rate / 100, 2);
            if (! $settings['enabled'] || ! $this->hasActiveReferrer($student) || ($min !== null && $printSubtotal < $min)
                || $amount <= 0 || $this->rewardRepository->existsForReferee($student->id)) {
                return null;
            }

            return $this->rewardRepository->create([
                'referrer_id' => $student->referred_by,
                'referee_id' => $student->id,
                'order_id' => $orderId,
                'base_amount' => round($printSubtotal, 2),
                'type' => $type,
                'rate' => $rate,
                'amount' => $amount,
                'status' => ReferralReward::STATUS_PENDING,
            ]);
        });
    }

    // the order is Delivered AND Paid (checked by the caller): its pending reward -> approved and added to the referrer's balance
    public function approveForOrder(int $orderId): ?ReferralReward
    {
        return DB::transaction(function () use ($orderId) {
            $reward = $this->rewardRepository->findForOrderLocked($orderId);
            if (! $reward || $reward->status !== ReferralReward::STATUS_PENDING) {
                return null;
            }
            $this->referrerRepository->findLocked($reward->referrer_id);

            $reward->status = ReferralReward::STATUS_APPROVED;
            $this->rewardRepository->save($reward);
            $this->referrerRepository->addBalance($reward->referrer_id, (float) $reward->amount);

            return $reward;
        });
    }

    // the order's printing changed (a page fix): its pending reward is recalculated with the reward's own type + rate; an approved /
    // paid one is never touched
    public function updateForOrder(int $orderId, float $printSubtotal): void
    {
        DB::transaction(function () use ($orderId, $printSubtotal) {
            $reward = $this->rewardRepository->findForOrderLocked($orderId);
            if (! $reward || $reward->status !== ReferralReward::STATUS_PENDING) {
                return;
            }
            $reward->base_amount = round($printSubtotal, 2);
            $reward->amount = round($reward->type === ReferralReward::TYPE_FIXED ? (float) $reward->rate : $printSubtotal * (float) $reward->rate / 100, 2);
            $this->rewardRepository->save($reward);
        });
    }

    /**
     * The order is cancelled. If it is a student's first order: first_order_id -> null and its pending reward is deleted
     * (not marked cancelled), which frees the one-reward-per-referee slot for his next order.
     * An approved / paid reward is never touched (then first_order_id is kept too). true = something was reset.
     */
    public function cancelForOrder(int $orderId): bool
    {
        return DB::transaction(function () use ($orderId) {
            $reward = $this->rewardRepository->findForOrderLocked($orderId);
            if ($reward && $reward->status !== ReferralReward::STATUS_PENDING) {
                return false;
            }

            $student = $this->referrerRepository->findByFirstOrderLocked($orderId);
            if ($reward) {
                $this->rewardRepository->deleteReward($reward);
            }
            if ($student) {
                $this->referrerRepository->clearFirstOrder($student->id);
            }

            return (bool) ($reward || $student);
        });
    }

    /**
     * Pays the student's whole balance: a payout row, his approved rewards -> paid (in it), balance -> 0.
     * null (nothing done) when the balance is 0.
     */
    public function payout(Student $student, string $method, ?string $reference, ?string $notes, User $admin): ?ReferralPayout
    {
        return DB::transaction(function () use ($student, $method, $reference, $notes, $admin) {
            $locked = $this->referrerRepository->findLocked($student->id);
            $amount = round((float) ($locked?->balance ?? 0), 2);
            if ($amount <= 0) {
                return null;
            }

            $payout = $this->payoutRepository->create([
                'student_id' => $locked->id,
                'amount' => $amount,
                'method' => $method,
                'reference' => $reference,
                'notes' => $notes,
                'paid_by' => $admin->id,
                'paid_at' => now(),
            ]);
            $this->rewardRepository->markApprovedPaid($locked->id, $payout->id);
            $this->referrerRepository->resetBalance($locked->id);
            $student->balance = 0;

            return $payout;
        });
    }

    /* ---------------- pages ---------------- */

    public function findStudent($id): Student
    {
        return $this->referrerRepository->findOrFail($id);
    }

    public function referrersQuery()
    {
        return $this->referrerRepository->listQuery();
    }

    // what is owed to the code owners now (the dashboard)
    public function balancesTotal(): float
    {
        return $this->referrerRepository->balancesTotal();
    }

    public function payoutsQuery()
    {
        return $this->payoutRepository->listQuery();
    }

    /**
     * The students this one referred: [['id', 'first_name', 'registered_at', 'status']] newest first.
     * status: registered (no order yet) | ordered (first order placed) | rewarded (its reward is approved or paid).
     */
    public function referredStudents(Student $referrer): Collection
    {
        $referees = $this->referrerRepository->referredBy($referrer->id);
        $rewards = $this->rewardRepository->statusesByReferee($referees->pluck('id')->all());

        return $referees->map(fn (Student $referee) => [
            'id' => $referee->id,
            'first_name' => $this->firstName($referee->name),
            'registered_at' => $referee->created_at,
            'status' => in_array($rewards[$referee->id] ?? null, [ReferralReward::STATUS_APPROVED, ReferralReward::STATUS_PAID], true)
                ? 'rewarded' : ($referee->first_order_id !== null ? 'ordered' : 'registered'),
        ]);
    }

    public function rewardsOf(Student $referrer): Collection
    {
        return $this->rewardRepository->forReferrer($referrer->id);
    }

    public function payoutsOf(Student $student): Collection
    {
        return $this->payoutRepository->forStudent($student->id);
    }

    // only the first name of another student is shown to a referrer
    public function firstName(?string $name): string
    {
        return Str::before(trim((string) $name), ' ') ?: '—';
    }

    // percent | fixed (anything else reads as percent)
    private function type(string $key): string
    {
        return $this->settingService->get($key) === ReferralReward::TYPE_FIXED ? ReferralReward::TYPE_FIXED : ReferralReward::TYPE_PERCENT;
    }

    private function hasActiveReferrer(Student $student): bool
    {
        if (! $student->referred_by) {
            return false;
        }
        $referrer = $this->referrerRepository->findOrFail($student->referred_by);

        return ! $referrer->trashed();
    }
}
