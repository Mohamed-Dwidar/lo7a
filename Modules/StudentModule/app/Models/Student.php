<?php

namespace Modules\StudentModule\app\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\PickupPointModule\app\Models\PickupPoint;
use Modules\UserModule\app\Contracts\Userable;
use Modules\UserModule\app\Models\Concerns\HasUserAccount;

// Student (users.userable_type = this class name); its login (email / password) is its User.
// Soft deleted: the row and its User stay (the mobile number / email stay taken), he can no longer log in.
class Student extends Model implements Userable
{
    use HasUserAccount, SoftDeletes;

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
        return $this->belongsTo(Student::class, 'referred_by')->withTrashed();
    }

    public function referrals(): HasMany
    {
        return $this->hasMany(Student::class, 'referred_by');
    }

    // the college / pickup point chosen at register
    public function pickupPoint(): BelongsTo
    {
        return $this->belongsTo(PickupPoint::class)->withTrashed();
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(StudentAddress::class);
    }

    // the mobile number for a wa.me link, which wants the country code: 010… -> 2010… ('' without a number)
    public function whatsappNumber(): string
    {
        $phone = (string) $this->phone;

        return preg_replace('/\D/', '', str_starts_with($phone, '0') ? '2' . $phone : $phone);
    }

    public function homeRoute(): string
    {
        return 'account.dashboard';
    }
}
