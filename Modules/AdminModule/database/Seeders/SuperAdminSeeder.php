<?php

namespace Modules\AdminModule\database\Seeders;

use Illuminate\Database\Seeder;
use Modules\AdminModule\app\Services\AdminService;
use Modules\UserModule\app\Repositories\UserRepository;

// The first super-admin: admin@lo7a.net / password — change the password after the first login. Skipped when the email exists.
class SuperAdminSeeder extends Seeder
{
    public function run(AdminService $adminService, UserRepository $users): void
    {
        if ($users->findByEmail('admin@lo7a.net')) {
            return;
        }

        $adminService->create([
            'name' => 'المدير العام',
            'email' => 'admin@lo7a.net',
            'password' => 'password',
            'status' => 'active',
            'role' => 'super-admin',
        ]);
    }
}
