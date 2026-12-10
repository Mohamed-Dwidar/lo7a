<?php

namespace Modules\AdminModule\app\Services;

use Illuminate\Support\Facades\DB;
use Modules\AdminModule\app\Models\Admin;
use Modules\AdminModule\app\Repositories\AdminRepository;
use Modules\UserModule\app\Contracts\Userable;
use Modules\UserModule\app\Models\User;
use Modules\UserModule\app\Services\UserService;

/**
 * Admins = an Admin (name / phone / status) + its User (login, users.userable_type = Admin class) with ONE role (spatie, on the User).
 * Guards: an admin can not delete / deactivate himself or drop his own super-admin role,
 * and there is always at least one active super-admin.
 */
class AdminService
{
    private $adminRepository;

    private $userService;

    public function __construct(AdminRepository $adminRepository, UserService $userService)
    {
        $this->adminRepository = $adminRepository;
        $this->userService = $userService;
    }

    public function listQuery()
    {
        return $this->adminRepository->listQuery();
    }

    public function findOne($id): Admin
    {
        return $this->adminRepository->findOrFail($id);
    }

    // $data: name, email, phone, password, status, role
    public function create(array $data): Admin
    {
        return DB::transaction(function () use ($data) {
            $admin = $this->adminRepository->create($this->adminData($data));
            $user = $this->userService->createFor($admin, $data);
            $user->syncRoles([$data['role']]);

            return $admin;
        });
    }

    // null = saved, else the error message
    public function update($id, array $data, User $actor): ?string
    {
        $admin = $this->findOne($id);
        $user = $admin->user;

        if ($error = $this->updateError($admin, $data, $actor)) {
            return $error;
        }

        DB::transaction(function () use ($admin, $user, $data) {
            $this->adminRepository->update($this->adminData($data), $admin->id);
            $this->userService->update($user, $data);
            $user->syncRoles([$data['role']]);
        });

        return null;
    }

    // the admin himself (My account): name, phone, email; never the status or the role
    public function updateProfile(User $user, array $data): void
    {
        DB::transaction(function () use ($user, $data) {
            $this->adminRepository->update(['name' => $data['name'], 'phone' => $data['phone'] ?? null], $user->userable_id);
            $this->userService->update($user, ['email' => $data['email']]);
        });
    }

    public function changePassword(User $user, string $password): void
    {
        $this->userService->update($user, ['password' => $password]);
    }

    // $data: alert_sound and / or alert_desktop
    public function saveAlerts(User $user, array $data): void
    {
        $this->adminRepository->update(array_intersect_key($data, array_flip(['alert_sound', 'alert_desktop'])), $user->userable_id);
    }

    private function adminData(array $data): array
    {
        return [
            'name' => $data['name'],
            'phone' => $data['phone'] ?? null,
            'status' => $data['status'] ?? Userable::STATUS_ACTIVE,
        ];
    }

    // null = deleted, else the error message (deleting the Admin deletes its User, HasUserAccount)
    public function deleteOne($id, User $actor): ?string
    {
        $admin = $this->findOne($id);
        if ($admin->user && $admin->user->is($actor)) {
            return __('admins.cannot_delete_self');
        }
        if ($this->isLastSuperAdmin($admin)) {
            return __('admins.last_super_admin');
        }

        $admin->delete();
        return null;
    }

    private function updateError(Admin $admin, array $data, User $actor): ?string
    {
        $self = $admin->user->is($actor);
        if ($self && ($data['status'] ?? Userable::STATUS_ACTIVE) !== Userable::STATUS_ACTIVE) {
            return __('admins.cannot_deactivate_self');
        }
        $losesSuperAdmin = $admin->user->hasRole('super-admin')
            && ($data['role'] !== 'super-admin' || ($data['status'] ?? Userable::STATUS_ACTIVE) !== Userable::STATUS_ACTIVE);
        if ($losesSuperAdmin && $self) {
            return __('admins.cannot_change_own_role');
        }
        if ($losesSuperAdmin && $this->isLastSuperAdmin($admin)) {
            return __('admins.last_super_admin');
        }

        return null;
    }

    private function isLastSuperAdmin(Admin $admin): bool
    {
        return $admin->user?->hasRole('super-admin') && $this->adminRepository->countActiveWithRole('super-admin', $admin->id) === 0;
    }
}
