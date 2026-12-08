<?php

namespace Modules\StudentModule\app\Repositories;

use Modules\StudentModule\app\Models\Student;
use Prettus\Repository\Eloquent\BaseRepository;

class StudentRepository extends BaseRepository
{
    public function model()
    {
        return Student::class;
    }

    public function findByReferralCode(?string $code): ?Student
    {
        return $code ? Student::where('referral_code', $code)->first() : null;
    }

    public function findByPhone(string $phone): ?Student
    {
        return Student::where('phone', $phone)->first();
    }

    public function referralCodeExists(string $code): bool
    {
        return Student::where('referral_code', $code)->exists();
    }
}
