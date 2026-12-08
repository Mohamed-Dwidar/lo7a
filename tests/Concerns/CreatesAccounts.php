<?php

namespace Tests\Concerns;

use Modules\AdminModule\app\Services\AdminService;
use Modules\AdminModule\app\Services\RoleService;
use Modules\AdminModule\database\Seeders\PermissionsSeeder;
use Modules\UserModule\app\Models\User;
use Modules\StudentModule\app\Services\StudentService;

// accounts built through the real services (the same path as register / the admin screens)
trait CreatesAccounts
{
    protected function seedPermissions(): void
    {
        $this->seed(PermissionsSeeder::class);
    }

    protected function makeStudent(array $data = []): User
    {
        return app(StudentService::class)->register($data + [
            'name' => 'Test Student',
            'email' => 'student' . uniqid() . '@example.com',
            'phone' => '01000000000',
            'password' => 'secret-123',
        ]);
    }

    protected function makeAdmin(string $role = 'super-admin', array $data = []): User
    {
        $admin = app(AdminService::class)->create($data + [
            'name' => 'Test Admin',
            'email' => 'admin' . uniqid() . '@example.com',
            'password' => 'secret-123',
            'status' => 'active',
            'role' => $role,
        ]);

        return $admin->user;
    }

    protected function makeRole(string $name, array $permissions = []): void
    {
        app(RoleService::class)->create(['name' => $name, 'permissions' => $permissions]);
    }
}
