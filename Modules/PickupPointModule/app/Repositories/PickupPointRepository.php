<?php

namespace Modules\PickupPointModule\app\Repositories;

use App\Repositories\Concerns\SortOrderQueries;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Modules\PickupPointModule\app\Models\PickupPoint;
use Prettus\Repository\Eloquent\BaseRepository;

class PickupPointRepository extends BaseRepository
{
    use SortOrderQueries;

    public function model()
    {
        return PickupPoint::class;
    }

    public function listQuery()
    {
        return PickupPoint::query();
    }

    public function findOrFail($id): PickupPoint
    {
        return PickupPoint::findOrFail($id);
    }

    // active points, in their sort order
    public function active(): Collection
    {
        return PickupPoint::active()->ordered()->get();
    }

    // a student who is not deleted has this point (read through the table: this module does not import StudentModule)
    public function isUsedByStudents(int $id): bool
    {
        return DB::table('students')->where('pickup_point_id', $id)->whereNull('deleted_at')->exists();
    }

    public function nameExists(string $name): bool
    {
        return PickupPoint::where('name', $name)->exists();
    }

    public function save(PickupPoint $point): bool
    {
        return $point->save();
    }
}
