<?php

namespace Modules\StudentModule\app\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\StudentModule\app\Models\Student;
use Modules\StudentModule\app\Repositories\StudentRepository;
use Modules\UserModule\app\Contracts\Userable;
use Modules\UserModule\app\Models\User;
use Modules\UserModule\app\Services\UserService;

class StudentService
{
    private $studentRepository;

    private $userService;

    public function __construct(StudentRepository $studentRepository, UserService $userService)
    {
        $this->studentRepository = $studentRepository;
        $this->userService = $userService;
    }

    /**
     * Register: a Student + its User (login), nothing else (the userable type is never taken from the request).
     * $data: name, email, phone, password, pickup_point_id (college),
     * referral_code (optional: the code of the student who invited him).
     */
    public function register(array $data): User
    {
        return DB::transaction(function () use ($data) {
            $referrer = $this->studentRepository->findByReferralCode($data['referral_code'] ?? null);

            $student = $this->studentRepository->create([
                'name' => $data['name'],
                'phone' => $data['phone'] ?? null,
                'status' => Userable::STATUS_ACTIVE,
                'referral_code' => $this->newReferralCode(),
                'referred_by' => $referrer?->id,
                'pickup_point_id' => $data['pickup_point_id'] ?? null,
            ]);

            return $this->userService->createFor($student, [
                'email' => $data['email'],
                'password' => $data['password'],
            ]);
        });
    }

    // $data: name, email, phone, pickup_point_id (the email is the login, in users)
    public function updateProfile(Student $student, array $data): Student
    {
        return DB::transaction(function () use ($student, $data) {
            $this->studentRepository->update([
                'name' => $data['name'],
                'phone' => $data['phone'],
                'pickup_point_id' => $data['pickup_point_id'],
            ], $student->id);
            $this->userService->update($student->user, ['email' => $data['email']]);

            return $student->refresh();
        });
    }

    // the login of the student with this mobile number (students log in with it)
    public function findUserByPhone(string $phone): ?User
    {
        return $this->studentRepository->findByPhone($phone)?->user;
    }

    public function changePassword(User $user, string $password): User
    {
        return $this->userService->update($user, ['password' => $password]);
    }

    // 8 characters, no look-alike letters / digits (0 O 1 I), unique
    public function newReferralCode(): string
    {
        do {
            $code = '';
            for ($i = 0; $i < 8; $i++) {
                $code .= '23456789ABCDEFGHJKLMNPQRSTUVWXYZ'[random_int(0, 31)];
            }
        } while ($this->studentRepository->referralCodeExists($code));

        return $code;
    }

    public function normalizeReferralCode(?string $code): ?string
    {
        $code = Str::upper(trim((string) $code));

        return $code === '' ? null : $code;
    }
}
