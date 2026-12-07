<?php

namespace Modules\AdminModule\app\Services;

use Illuminate\Support\Facades\DB;
use Modules\AdminModule\app\Repositories\PermissionRepository;
use Modules\AdminModule\app\Repositories\RoleRepository;
use Spatie\Permission\Models\Role;

/**
 * Roles of the admins (spatie, guard "web"). super-admin is fixed: it passes every check (Gate::before),
 * it can not be renamed, edited or deleted. Permission names come from PermissionsSeeder.
 */
class RoleService
{
    const SUPER_ADMIN = 'super-admin';

    private $roleRepository;

    private $permissionRepository;

    public function __construct(RoleRepository $roleRepository, PermissionRepository $permissionRepository)
    {
        $this->roleRepository = $roleRepository;
        $this->permissionRepository = $permissionRepository;
    }

    public function listQuery()
    {
        return $this->roleRepository->listQuery();
    }

    public function findOne($id): Role
    {
        return $this->roleRepository->findOrFail($id);
    }

    // [name => label] for the admin form (super-admin first)
    public function options(): array
    {
        $names = $this->roleRepository->names();

        return array_map(fn ($name) => $this->label($name), $names);
    }

    public function label(string $name): string
    {
        return $name === self::SUPER_ADMIN ? __('adminmodule::roles.super_admin') : $name;
    }

    // [name => label] of every permission, for the checkboxes
    public function permissionOptions(): array
    {
        $options = [];
        foreach ($this->permissionRepository->names() as $name) {
            $options[$name] = __('adminmodule::permissions.' . $name);
        }

        return $options;
    }

    public function isFixed(Role $role): bool
    {
        return $role->name === self::SUPER_ADMIN;
    }

    // $data: name, permissions[]
    public function create(array $data): Role
    {
        return DB::transaction(function () use ($data) {
            $role = $this->roleRepository->create(['name' => $data['name'], 'guard_name' => 'web']);
            $role->syncPermissions($data['permissions'] ?? []);

            return $role;
        });
    }

    // null = saved, else the error message
    public function update($id, array $data): ?string
    {
        $role = $this->findOne($id);
        if ($this->isFixed($role)) {
            return __('adminmodule::roles.fixed');
        }

        DB::transaction(function () use ($role, $data) {
            $role->update(['name' => $data['name']]);
            $role->syncPermissions($data['permissions'] ?? []);
        });

        return null;
    }

    // null = deleted, else the error message
    public function deleteOne($id): ?string
    {
        $role = $this->findOne($id);
        if ($this->isFixed($role)) {
            return __('adminmodule::roles.fixed');
        }
        if ($role->users_count > 0) {
            return __('adminmodule::roles.in_use');
        }

        $role->delete();
        return null;
    }
}
