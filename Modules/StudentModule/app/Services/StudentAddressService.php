<?php

namespace Modules\StudentModule\app\Services;

use Illuminate\Support\Facades\DB;
use Modules\StudentModule\app\Models\Student;
use Modules\StudentModule\app\Models\StudentAddress;
use Modules\StudentModule\app\Repositories\StudentAddressRepository;

// A student's addresses: always for the given (logged in) student, and only one default per student.
class StudentAddressService
{
    const FIELDS = ['label', 'zone_id', 'street', 'building', 'floor', 'apartment', 'landmark', 'lat', 'lng'];

    private $addressRepository;

    public function __construct(StudentAddressRepository $addressRepository)
    {
        $this->addressRepository = $addressRepository;
    }

    public function defaultFor(Student $student): ?StudentAddress
    {
        return $this->addressRepository->defaultFor($student);
    }

    // creates the default address or updates it
    public function saveDefault(Student $student, array $data): StudentAddress
    {
        $fields = array_intersect_key($data, array_flip(self::FIELDS)) + array_fill_keys(self::FIELDS, null);

        return DB::transaction(function () use ($student, $fields) {
            $address = $this->addressRepository->defaultFor($student);
            if ($address) {
                $address->fill($fields);
                $address->is_default = true;
                $this->addressRepository->save($address);
            } else {
                $address = $this->addressRepository->createFor($student, $fields + ['is_default' => true]);
            }
            $this->addressRepository->clearDefaultExcept($student, $address->id);

            return $address;
        });
    }
}
