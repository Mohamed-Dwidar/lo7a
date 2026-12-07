<?php

namespace Modules\AdminModule\app\Repositories;

use Prettus\Repository\Eloquent\BaseRepository;
use Spatie\Permission\Models\Permission;

class PermissionRepository extends BaseRepository
{
    public function model()
    {
        return Permission::class;
    }

    // [name, ...] in the seeder order
    public function names(): array
    {
        return Permission::where('guard_name', 'web')->orderBy('id')->pluck('name')->all();
    }

    public function findOrCreate(string $name): Permission
    {
        return Permission::findOrCreate($name, 'web');
    }
}
