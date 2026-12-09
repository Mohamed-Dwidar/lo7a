<?php

namespace Modules\ZoneModule\app\Repositories;

use App\Repositories\Concerns\SortOrderQueries;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Modules\ZoneModule\app\Models\Zone;
use Prettus\Repository\Eloquent\BaseRepository;

class ZoneRepository extends BaseRepository
{
    use SortOrderQueries;

    public function model()
    {
        return Zone::class;
    }

    public function listQuery()
    {
        return Zone::query();
    }

    public function findOrFail($id): Zone
    {
        return Zone::findOrFail($id);
    }

    public function active(): Collection
    {
        return Zone::active()->ordered()->get();
    }

    // an address of a student who is not deleted is in this zone (read through the tables: this module does not import StudentModule)
    public function isUsedByAddresses(int $id): bool
    {
        return DB::table('student_addresses')
            ->join('students', 'students.id', '=', 'student_addresses.student_id')
            ->where('student_addresses.zone_id', $id)
            ->whereNull('students.deleted_at')
            ->exists();
    }

    // every zone, soft-deleted ones too
    public function setAllDeliveryFees(float $fee): int
    {
        return Zone::withTrashed()->update(['delivery_fee' => $fee]);
    }

    public function nameExists(string $name): bool
    {
        return Zone::where('name', $name)->exists();
    }

    public function save(Zone $zone): bool
    {
        return $zone->save();
    }
}
