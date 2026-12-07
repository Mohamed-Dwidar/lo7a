<?php

namespace Modules\StudentModule\app\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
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
     * $data: name, email, phone, password, referral_code (optional: the code of the student who invited him).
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
            ]);

            return $this->userService->createFor($student, [
                'email' => $data['email'],
                'password' => $data['password'],
            ]);
        });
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
