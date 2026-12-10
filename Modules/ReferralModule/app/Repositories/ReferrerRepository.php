<?php

namespace Modules\ReferralModule\app\Repositories;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Modules\ReferralModule\app\Models\ReferralReward;
use Modules\StudentModule\app\Models\Student;
use Prettus\Repository\Eloquent\BaseRepository;

// students seen as referrers / referees: the referral columns of students (referred_by, balance, first_order_id)
class ReferrerRepository extends BaseRepository
{
    public function model()
    {
        return Student::class;
    }

    // deleted students too (a deleted referrer may still have a balance to pay out)
    public function findOrFail($id): Student
    {
        return Student::withTrashed()->findOrFail($id);
    }

    // the student row locked until the transaction ends (balance / first_order_id changes)
    public function findLocked(int $id): ?Student
    {
        return Student::withTrashed()->whereKey($id)->lockForUpdate()->first();
    }

    // the referrers list (admin): students who referred someone (deleted referees count), with their totals
    public function listQuery()
    {
        $earned = [ReferralReward::STATUS_APPROVED, ReferralReward::STATUS_PAID];

        return Student::withTrashed()
            ->select('students.id', 'students.name', 'students.phone', 'students.balance', 'students.deleted_at')
            ->selectSub(DB::table('students as referees')->selectRaw('count(*)')->whereColumn('referees.referred_by', 'students.id'), 'referrals_count')
            ->selectSub(DB::table('referral_rewards')->selectRaw('coalesce(sum(amount), 0)')->whereColumn('referral_rewards.referrer_id', 'students.id')->whereIn('status', $earned), 'approved_total')
            ->selectSub(DB::table('referral_payouts')->selectRaw('coalesce(sum(amount), 0)')->whereColumn('referral_payouts.student_id', 'students.id'), 'paid_total')
            ->whereExists(fn ($query) => $query->from('students as referees')->whereColumn('referees.referred_by', 'students.id'));
    }

    // the students this one referred (deleted ones left out), newest first
    public function referredBy(int $referrerId): Collection
    {
        return Student::where('referred_by', $referrerId)->latest('id')->get(['id', 'name', 'created_at', 'first_order_id']);
    }

    // the student whose first order this is, locked until the transaction ends
    public function findByFirstOrderLocked(int $orderId): ?Student
    {
        return Student::withTrashed()->where('first_order_id', $orderId)->lockForUpdate()->first();
    }

    public function clearFirstOrder(int $studentId): void
    {
        Student::withTrashed()->whereKey($studentId)->update(['first_order_id' => null]);
    }

    public function setFirstOrder(int $studentId, int $orderId): void
    {
        Student::withTrashed()->whereKey($studentId)->update(['first_order_id' => $orderId]);
    }

    public function addBalance(int $studentId, float $amount): void
    {
        Student::withTrashed()->whereKey($studentId)->increment('balance', $amount);
    }

    // every balance waiting for a payout (deleted students too: they can still be paid)
    public function balancesTotal(): float
    {
        return round((float) Student::withTrashed()->sum('balance'), 2);
    }

    public function resetBalance(int $studentId): void
    {
        Student::withTrashed()->whereKey($studentId)->update(['balance' => 0]);
    }
}
