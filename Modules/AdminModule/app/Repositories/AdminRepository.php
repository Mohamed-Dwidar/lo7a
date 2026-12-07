<?php

namespace Modules\AdminModule\app\Repositories;

use Modules\AdminModule\app\Models\Admin;
use Modules\UserModule\app\Contracts\Userable;
use Prettus\Repository\Eloquent\BaseRepository;

class AdminRepository extends BaseRepository
{
    public function model()
    {
        return Admin::class;
    }

    // admins with their login (users.email) and roles, for the list
    public function listQuery()
    {
        return Admin::query()
            ->join('users', function ($join) {
                $join->on('users.userable_id', '=', 'admins.id')->where('users.userable_type', Admin::class);
            })
            ->select('admins.*', 'users.id as user_id', 'users.email')
            ->with('user.roles');
    }

    public function findOrFail($id): Admin
    {
        return Admin::with('user.roles')->findOrFail($id);
    }

    // active admins holding the role, except one admin
    public function countActiveWithRole(string $role, $exceptAdminId = null): int
    {
        return Admin::where('status', Userable::STATUS_ACTIVE)->whereHas('user', function ($query) use ($role) {
            $query->whereHas('roles', fn ($roles) => $roles->where('name', $role));
        })->when($exceptAdminId, fn ($query) => $query->whereKeyNot($exceptAdminId))->count();
    }
}
