<?php

namespace Modules\StudentModule\app\Repositories;

use Modules\StudentModule\app\Models\Student;
use Modules\StudentModule\app\Models\StudentAddress;
use Prettus\Repository\Eloquent\BaseRepository;

class StudentAddressRepository extends BaseRepository
{
    public function model()
    {
        return StudentAddress::class;
    }

    public function defaultFor(Student $student): ?StudentAddress
    {
        return $student->addresses()->where('is_default', true)->latest('id')->first();
    }

    public function createFor(Student $student, array $data): StudentAddress
    {
        return $student->addresses()->create($data);
    }

    public function save(StudentAddress $address): bool
    {
        return $address->save();
    }

    // every other address of the student stops being the default
    public function clearDefaultExcept(Student $student, int $addressId): void
    {
        $student->addresses()->whereKeyNot($addressId)->where('is_default', true)->update(['is_default' => false]);
    }
}
