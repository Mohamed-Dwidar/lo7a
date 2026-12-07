<?php

namespace Modules\UserModule\app\Services;

use Illuminate\Database\Eloquent\Model;
use Modules\UserModule\app\Models\User;
use Modules\UserModule\app\Repositories\UserRepository;

class UserService
{
    private $userRepository;

    public function __construct(UserRepository $userRepository)
    {
        $this->userRepository = $userRepository;
    }

    public function findOne($id)
    {
        return $this->userRepository->find($id);
    }

    // the login (email / password) of a userable (Student, Admin); the password is hashed by the User cast
    public function createFor(Model $userable, array $data): User
    {
        return $this->userRepository->createForUserable($userable, [
            'email' => $data['email'],
            'password' => $data['password'],
        ]);
    }

    // the email (when sent); the password only when a new one is sent
    public function update(User $user, array $data): User
    {
        if (array_key_exists('email', $data)) {
            $user->email = $data['email'];
        }
        if (!empty($data['password'])) {
            $user->password = $data['password'];
        }
        $this->userRepository->save($user);

        return $user;
    }
}
