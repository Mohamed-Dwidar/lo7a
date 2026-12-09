<?php

namespace Modules\AdminModule\database\Seeders;

use Illuminate\Database\Seeder;
use Modules\AdminModule\app\Repositories\PermissionRepository;
use Modules\AdminModule\app\Repositories\RoleRepository;
use Spatie\Permission\PermissionRegistrar;

/**
 * The admin permissions (guard "web") + the super-admin role. Safe to run again.
 * Names are used by routes / menus (can:orders ...) and labelled in lang/{en,ar}/messages.php (messages.permissions):
 * renaming one = update every reference (CLAUDE.md Rules).
 */
class PermissionsSeeder extends Seeder
{
    const PERMISSIONS = ['orders', 'students', 'pricing', 'coupons', 'referrals', 'ratings', 'content', 'admins', 'pickup_points', 'zones'];

    public function run(PermissionRepository $permissions, RoleRepository $roles): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::PERMISSIONS as $name) {
            $permissions->findOrCreate($name);
        }

        // no permissions attached: it passes every check through Gate::before (AppServiceProvider)
        $roles->findOrCreate('super-admin');
    }
}
