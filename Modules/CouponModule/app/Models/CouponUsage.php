<?php

namespace Modules\CouponModule\app\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\StudentModule\app\Models\Student;

// one order that used a coupon. Deleted when that order is cancelled (CouponService::releaseForOrder()).
class CouponUsage extends Model
{
    protected $fillable = ['coupon_id', 'student_id', 'order_id', 'base_amount', 'discount'];

    protected function casts(): array
    {
        return [
            'base_amount' => 'decimal:2',
            'discount' => 'decimal:2',
        ];
    }

    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class)->withTrashed();
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class)->withTrashed();
    }
}
