<?php

namespace Modules\PickupPointModule\app\Services;

use App\Services\Concerns\ReordersRows;
use Illuminate\Support\Collection;
use Modules\PickupPointModule\app\Models\PickupPoint;
use Modules\PickupPointModule\app\Repositories\PickupPointRepository;

/**
 * Pickup points (admin screen + the choices shown to students). Inactive points are never shown to students.
 * A point used by students can not be deleted (deactivate it instead).
 */
class PickupPointService
{
    use ReordersRows;   // reorder(): drag and drop in the admin list

    private $pickupPointRepository;

    public function __construct(PickupPointRepository $pickupPointRepository)
    {
        $this->pickupPointRepository = $pickupPointRepository;
    }

    protected function sortRepository()
    {
        return $this->pickupPointRepository;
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

    // $data: name, address, notes, lat, lng, delivery_fee, is_active, sort_order (optional: not on the admin form, a new point goes last)
    public function create(array $data): PickupPoint
    {
        $sortOrder = $data['sort_order'] ?? $this->nextSortOrder();

        return $this->pickupPointRepository->create($this->pointData($data) + ['sort_order' => (int) $sortOrder]);
    }

    // sort_order is kept as it is
    public function update($id, array $data): PickupPoint
    {
        $this->findOne($id);

        return $this->pickupPointRepository->update($this->pointData($data), $id);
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
            'delivery_fee' => $data['delivery_fee'] ?? 0,
            'is_active' => (bool) ($data['is_active'] ?? true),
        ];
    }
}
