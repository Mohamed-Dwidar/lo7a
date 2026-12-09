<?php

namespace Modules\ReferralModule\app\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\StudentModule\app\Models\Student;
use Modules\UserModule\app\Models\User;

// money paid to a referrer: his whole balance at that time; the approved rewards it covers point to it
class ReferralPayout extends Model
{
    const METHODS = ['cash', 'instapay', 'wallet'];

    protected $fillable = ['student_id', 'amount', 'method', 'reference', 'notes', 'paid_by', 'paid_at'];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'paid_at' => 'datetime',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class)->withTrashed();
    }

    // the admin's login (null if it was removed)
    public function paidBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'paid_by');
    }

    public function rewards(): HasMany
    {
        return $this->hasMany(ReferralReward::class, 'payout_id');
    }
}
