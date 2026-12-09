<?php

namespace Modules\CouponModule\app\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A discount coupon. code: stored upper-case. type percent: value % of the base (print + extras, no delivery), capped by
 * max_discount; fixed: value, never more than the base. starts_at / expires_at: dates (whole days). Soft deleted.
 * Rules and status: CouponService.
 */
class Coupon extends Model
{
    use SoftDeletes;

    const TYPE_PERCENT = 'percent';
    const TYPE_FIXED = 'fixed';

    const TYPES = [self::TYPE_PERCENT, self::TYPE_FIXED];

    // the computed status of the admin list (CouponService::status())
    const STATUSES = ['active', 'scheduled', 'expired', 'used_up', 'off'];

    protected $fillable = ['code', 'notes', 'type', 'value', 'max_discount', 'min_order_amount', 'first_order_only',
        'usage_limit', 'per_student_limit', 'starts_at', 'expires_at', 'is_active'];

    protected function casts(): array
    {
        return [
            'value' => 'decimal:2',
            'max_discount' => 'decimal:2',
            'min_order_amount' => 'decimal:2',
            'first_order_only' => 'boolean',
            'usage_limit' => 'integer',
            'per_student_limit' => 'integer',
            'starts_at' => 'date',
            'expires_at' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function usages(): HasMany
    {
        return $this->hasMany(CouponUsage::class);
    }
}
