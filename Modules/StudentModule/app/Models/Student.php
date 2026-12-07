<?php

namespace Modules\StudentModule\app\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\UserModule\app\Contracts\Userable;
use Modules\UserModule\app\Models\Concerns\HasUserAccount;

// Student (users.userable_type = this class name); its login (email / password) is its User.
class Student extends Model implements Userable
{
    use HasUserAccount;

    protected $fillable = ['name', 'phone', 'status', 'referral_code', 'referred_by', 'balance', 'pickup_point_id'];

    protected function casts(): array
    {
        return [
            'balance' => 'decimal:2',
        ];
    }

    // the student whose referral code was used at register
    public function referrer(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'referred_by');
    }

    public function referrals(): HasMany
    {
        return $this->hasMany(Student::class, 'referred_by');
    }

    public function homeRoute(): string
    {
        return 'account.dashboard';
    }
}
