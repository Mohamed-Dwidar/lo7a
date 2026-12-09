<?php

namespace Modules\PickupPointModule\app\Repositories;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Modules\PickupPointModule\app\Models\PickupPoint;
use Prettus\Repository\Eloquent\BaseRepository;

class PickupPointRepository extends BaseRepository
{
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

    // [id => sort_order] of these points
    public function sortOrders(array $ids): array
    {
        return array_map('intval', PickupPoint::whereIn('id', $ids)->pluck('sort_order', 'id')->all());
    }

    // every point gets 10, 20, 30 ... in its current order (ties broken by name, then id)
    public function renumberAll(): void
    {
        PickupPoint::ordered()->orderBy('id')->pluck('id')->each(function ($id, $i) {
            $this->setSortOrder($id, ($i + 1) * 10);
        });
    }

    public function setSortOrder(int $id, int $sortOrder): void
    {
        PickupPoint::whereKey($id)->update(['sort_order' => $sortOrder]);
    }

    public function maxSortOrder(): int
    {
        return (int) PickupPoint::max('sort_order');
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
