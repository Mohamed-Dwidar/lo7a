<?php

namespace Modules\PickupPointModule\app\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Modules\PickupPointModule\app\Models\PickupPoint;
use Modules\PickupPointModule\app\Repositories\PickupPointRepository;

/**
 * Pickup points (admin screen + the choices shown to students). Inactive points are never shown to students.
 * A point used by students can not be deleted (deactivate it instead).
 */
class PickupPointService
{
    private $pickupPointRepository;

    public function __construct(PickupPointRepository $pickupPointRepository)
    {
        $this->pickupPointRepository = $pickupPointRepository;
    }

    public function listQuery()
    {
        return $this->pickupPointRepository->listQuery();
    }

    public function findOne($id): PickupPoint
    {
        return $this->pickupPointRepository->findOrFail($id);
    }

    // the points a student can choose (register / profile)
    public function activePoints(): Collection
    {
        return $this->pickupPointRepository->active();
    }

    public function activePointIds(): array
    {
        return $this->activePoints()->pluck('id')->all();
    }

    // $data: name, address, notes, lat, lng, is_active, sort_order (optional: not on the admin form, a new point goes last)
    public function create(array $data): PickupPoint
    {
        $sortOrder = $data['sort_order'] ?? $this->pickupPointRepository->maxSortOrder() + 10;

        return $this->pickupPointRepository->create($this->pointData($data) + ['sort_order' => (int) $sortOrder]);
    }

    // sort_order is kept as it is

    public function update($id, array $data): PickupPoint
    {
        $this->findOne($id);

        return $this->pickupPointRepository->update($this->pointData($data), $id);
    }

    /**
     * Drag and drop: $ids = the rows of the list page, in their new order. They swap the sort orders they already had,
     * so the points on other pages / hidden by a filter keep their place. Equal sort orders are renumbered first.
     */
    public function reorder(array $ids): void
    {
        $ids = array_map('intval', $ids);

        DB::transaction(function () use ($ids) {
            $current = $this->pickupPointRepository->sortOrders($ids);
            if (count(array_unique($current)) < count($ids)) {
                $this->pickupPointRepository->renumberAll();
                $current = $this->pickupPointRepository->sortOrders($ids);
            }

            $slots = array_values($current);
            sort($slots);
            foreach ($ids as $i => $id) {
                if ($current[$id] !== $slots[$i]) {
                    $this->pickupPointRepository->setSortOrder($id, $slots[$i]);
                }
            }
        });
    }

    public function setActive($id, bool $active): PickupPoint
    {
        $point = $this->findOne($id);
        $point->is_active = $active;
        $this->pickupPointRepository->save($point);

        return $point;
    }

    // null = deleted, else the error message
    public function deleteOne($id): ?string
    {
        $point = $this->findOne($id);
        if ($this->pickupPointRepository->isUsedByStudents($point->id)) {
            return __('messages.pickup_points.in_use');
        }

        $point->delete();
        return null;
    }

    private function pointData(array $data): array
    {
        return [
            'name' => $data['name'],
            'address' => $data['address'],
            'notes' => $data['notes'] ?? null,
            'lat' => $data['lat'] ?? null,
            'lng' => $data['lng'] ?? null,
            'is_active' => (bool) ($data['is_active'] ?? true),
        ];
    }
}
