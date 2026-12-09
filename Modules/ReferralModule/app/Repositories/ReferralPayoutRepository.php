<?php

namespace Modules\ReferralModule\app\Repositories;

use Illuminate\Support\Collection;
use Modules\ReferralModule\app\Models\ReferralPayout;
use Prettus\Repository\Eloquent\BaseRepository;

class ReferralPayoutRepository extends BaseRepository
{
    public function model()
    {
        return ReferralPayout::class;
    }

    // the payouts log (admin): with the student's name / phone (students.*) and the admin who paid
    public function listQuery()
    {
        return ReferralPayout::query()
            ->select('referral_payouts.*', 'students.name as student_name', 'students.phone as student_phone')
            ->join('students', 'students.id', '=', 'referral_payouts.student_id')
            ->with('paidBy.userable');
    }

    // the student's payouts, newest first
    public function forStudent(int $studentId): Collection
    {
        return ReferralPayout::with('paidBy.userable')->where('student_id', $studentId)->latest('paid_at')->latest('id')->get();
    }
}
