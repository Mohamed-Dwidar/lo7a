<?php

namespace Modules\CouponModule\app\Repositories;

use Illuminate\Support\Collection;
use Modules\CouponModule\app\Models\CouponUsage;
use Prettus\Repository\Eloquent\BaseRepository;

class CouponUsageRepository extends BaseRepository
{
    public function model()
    {
        return CouponUsage::class;
    }

    public function countForCoupon(int $couponId): int
    {
        return CouponUsage::where('coupon_id', $couponId)->count();
    }

    public function countForStudent(int $couponId, int $studentId): int
    {
        return CouponUsage::where('coupon_id', $couponId)->where('student_id', $studentId)->count();
    }

    public function existsForCoupon(int $couponId): bool
    {
        return CouponUsage::where('coupon_id', $couponId)->exists();
    }

    public function findForOrder(int $orderId): ?CouponUsage
    {
        return CouponUsage::where('order_id', $orderId)->first();
    }

    public function updateForOrder(int $orderId, float $base, float $discount): void
    {
        CouponUsage::where('order_id', $orderId)->update(['base_amount' => $base, 'discount' => $discount]);
    }

    // true when a row was deleted
    public function deleteForOrder(int $orderId): bool
    {
        return CouponUsage::where('order_id', $orderId)->delete() > 0;
    }

    // the coupon page: newest first, with the student
    public function forCoupon(int $couponId): Collection
    {
        return CouponUsage::with('student')->where('coupon_id', $couponId)->latest('id')->get();
    }
}
