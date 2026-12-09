<?php

namespace Modules\CouponModule\app\Repositories;

use Illuminate\Support\Facades\DB;
use Modules\CouponModule\app\Models\Coupon;
use Prettus\Repository\Eloquent\BaseRepository;

class CouponRepository extends BaseRepository
{
    // the uses of a coupon, as SQL (the list filters on it)
    const USES_SQL = '(select count(*) from coupon_usages where coupon_usages.coupon_id = coupons.id)';

    public function model()
    {
        return Coupon::class;
    }

    // the admin list: uses + total discount per coupon
    public function listQuery()
    {
        return Coupon::query()->withCount('usages')->withSum('usages', 'discount');
    }

    /**
     * Narrows the list to one computed status (CouponService::status() says the same in PHP), $today = Y-m-d:
     * off = inactive; expired = past its last day; used_up = uses reached the limit; scheduled = starts later; active = the rest.
     */
    public function whereStatus($query, string $status, string $today)
    {
        $expired = fn ($q) => $q->whereNotNull('expires_at')->where('expires_at', '<', $today);
        $usedUp = fn ($q) => $q->whereNotNull('usage_limit')->whereRaw(self::USES_SQL . ' >= usage_limit');
        $scheduled = fn ($q) => $q->whereNotNull('starts_at')->where('starts_at', '>', $today);

        return match ($status) {
            'off' => $query->where('is_active', false),
            'expired' => $query->where('is_active', true)->where($expired),
            'used_up' => $query->where('is_active', true)->whereNot($expired)->where($usedUp),
            'scheduled' => $query->where('is_active', true)->whereNot($expired)->whereNot($usedUp)->where($scheduled),
            'active' => $query->where('is_active', true)->whereNot($expired)->whereNot($usedUp)->whereNot($scheduled),
            default => $query,
        };
    }

    public function findOrFail($id): Coupon
    {
        return Coupon::findOrFail($id);
    }

    // with its uses / total discount (the coupon page)
    public function findWithTotals($id): Coupon
    {
        return $this->listQuery()->findOrFail($id);
    }

    // $code is upper-case already; deleted coupons are not found
    public function findByCode(string $code): ?Coupon
    {
        return Coupon::where('code', $code)->first();
    }

    // the same, locked until the transaction ends (redeem: no over-use)
    public function findByCodeLocked(string $code): ?Coupon
    {
        return Coupon::where('code', $code)->lockForUpdate()->first();
    }

    // deleted coupons count: their code stays taken
    public function codeExists(string $code): bool
    {
        return Coupon::withTrashed()->where('code', $code)->exists();
    }

    public function save(Coupon $coupon): bool
    {
        return $coupon->save();
    }

    // students.first_order_id, read fresh (the table is read directly: the module does not change students)
    public function firstOrderIdOf(int $studentId): ?int
    {
        $id = DB::table('students')->where('id', $studentId)->value('first_order_id');

        return $id === null ? null : (int) $id;
    }
}
