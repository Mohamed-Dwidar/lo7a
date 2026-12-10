<?php

namespace Modules\StudentModule\app\Services;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Modules\StudentModule\app\Models\Student;
use Modules\StudentModule\app\Notifications\SetPasswordNotification;
use Modules\StudentModule\app\Repositories\StudentRepository;
use Modules\UserModule\app\Contracts\Userable;
use Modules\UserModule\app\Services\AuthService;

/**
 * Students on the admin side (can:students): list, add / edit, active switch, password links, delete.
 * A student with orders, rewards, payouts or coupon uses can't be deleted (deactivate instead).
 */
class StudentAdminService
{
    public function __construct(
        private StudentRepository $studentRepository,
        private StudentService $studentService,
        private AuthService $authService,
    ) {}

    public function listQuery()
    {
        return $this->studentRepository->adminListQuery();
    }

    // $filters: StudentRepository::applyAdminFilters()
    public function applyFilters($query, array $filters)
    {
        return $this->studentRepository->applyAdminFilters($query, $filters);
    }

    // the dashboard's "New students"
    public function countRegistered(Carbon $from, Carbon $to): int
    {
        return $this->studentRepository->countRegistered($from, $to);
    }

    public function findOne($id): Student
    {
        return $this->studentRepository->findOrFail($id);
    }

    // ['orders', 'paid', 'due', 'refund']
    public function orderTotals(Student $student): array
    {
        return $this->studentRepository->orderTotals($student->id);
    }

    public function referrals(Student $student): Collection
    {
        return $this->studentRepository->referrals($student);
    }

    public function couponUses(Student $student): Collection
    {
        return $this->studentRepository->couponUses($student->id);
    }

    public function canDelete(Student $student): bool
    {
        return ! $this->studentRepository->hasRecords($student->id);
    }

    /**
     * $data: name, email, phone, pickup_point_id, referral_code (a friend's code, optional). The password is random and never
     * shown: the student sets his own from the emailed link. false = added, but the email could not be sent.
     */
    public function create(array $data): bool
    {
        $user = $this->studentService->register(['password' => Str::random(60)] + $data);

        // after the save: a mail server problem must not undo the account (the link can be sent again from the student page)
        return $this->sendLink(fn () => $this->authService->sendResetLink($user->email, Student::class, fn ($token) => new SetPasswordNotification($token))) === null;
    }

    // $data: name, email, phone, pickup_point_id
    public function update($id, array $data): Student
    {
        return $this->studentService->updateProfile($this->findOne($id), $data);
    }

    // an inactive student can't log in, and is logged out on his next page
    public function setActive($id, bool $active): Student
    {
        $student = $this->findOne($id);
        $student->status = $active ? Userable::STATUS_ACTIVE : Userable::STATUS_INACTIVE;
        $this->studentRepository->save($student);

        return $student;
    }

    // null = sent, else the error message
    public function sendPasswordLink($id): ?string
    {
        $student = $this->findOne($id);

        return $this->sendLink(fn () => $this->authService->sendResetLink($student->user->email, Student::class));
    }

    private function sendLink(callable $send): ?string
    {
        try {
            $status = $send();
        } catch (\Throwable $e) {
            report($e);

            return __('students.link_failed');
        }

        return $status === Password::RESET_LINK_SENT ? null : __($status);
    }

    // soft delete; null = deleted, else the error message
    public function deleteOne($id): ?string
    {
        return DB::transaction(function () use ($id) {
            $student = $this->studentRepository->findLocked($id);
            if (! $this->canDelete($student)) {
                return __('students.in_use');
            }
            $student->delete();

            return null;
        });
    }
}
