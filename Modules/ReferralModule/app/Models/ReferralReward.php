<?php

namespace Modules\ReferralModule\app\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\StudentModule\app\Models\Student;

// the referrer's reward for the referee's first order: pending -> approved (added to the balance) -> paid (in a payout).
// A pending reward of a cancelled first order is deleted (ReferralService::cancelForOrder()); 'cancelled' is not set by the code now.
class ReferralReward extends Model
{
    const STATUS_PENDING = 'pending';
    const STATUS_APPROVED = 'approved';
    const STATUS_PAID = 'paid';
    const STATUS_CANCELLED = 'cancelled';

    const STATUSES = [self::STATUS_PENDING, self::STATUS_APPROVED, self::STATUS_PAID, self::STATUS_CANCELLED];

    // type: rate is a percent of base_amount, or the fixed amount itself
    const TYPE_PERCENT = 'percent';
    const TYPE_FIXED = 'fixed';

    protected $fillable = ['referrer_id', 'referee_id', 'order_id', 'base_amount', 'type', 'rate', 'amount', 'status', 'payout_id'];

    protected function casts(): array
    {
        return [
            'base_amount' => 'decimal:2',
            'rate' => 'decimal:2',
            'amount' => 'decimal:2',
        ];
    }

    public function referrer(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'referrer_id')->withTrashed();
    }

    public function referee(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'referee_id')->withTrashed();
    }

    public function payout(): BelongsTo
    {
        return $this->belongsTo(ReferralPayout::class, 'payout_id');
    }
}
