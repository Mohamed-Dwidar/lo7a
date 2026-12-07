<?php

namespace Modules\AdminModule\app\Repositories;

use Prettus\Repository\Eloquent\BaseRepository;
use Spatie\Permission\Models\Role;

class RoleRepository extends BaseRepository
{
    public function model()
    {
        return Role::class;
    }

    public function listQuery()
    {
        return Role::query()->where('guard_name', 'web')->with('permissions')->withCount('users');
    }

    public function findOrFail($id): Role
    {
        return Role::where('guard_name', 'web')->with('permissions')->withCount('users')->findOrFail($id);
    }

    // [name => name]
    public function names(): array
    {
        return Role::where('guard_name', 'web')->orderBy('id')->pluck('name', 'name')->all();
    }

    public function findOrCreate(string $name): Role
    {
        return Role::findOrCreate($name, 'web');
    }
}
