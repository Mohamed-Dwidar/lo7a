<?php

namespace Modules\UserModule\app\Repositories;

use Illuminate\Database\Eloquent\Model;
use Modules\UserModule\app\Models\User;
use Prettus\Repository\Eloquent\BaseRepository;

class UserRepository extends BaseRepository
{
    public function model()
    {
        return User::class;
    }

    // the login row of a userable (Student, Admin): userable_type / userable_id are set by the relation, never from input
    public function createForUserable(Model $userable, array $data): User
    {
        return $userable->user()->create($data);
    }

    public function findByEmail(string $email): ?User
    {
        return User::where('email', $email)->first();
    }

    public function save(User $user): bool
    {
        return $user->save();
    }
}
