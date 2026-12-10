<?php

namespace Modules\ZoneModule\app\Services;

use App\Services\Concerns\ReordersRows;
use Illuminate\Support\Collection;
use Modules\ZoneModule\app\Models\Zone;
use Modules\ZoneModule\app\Repositories\ZoneRepository;

/**
 * Delivery zones (admin screen + the choices of the student address form).
 * delivery_fee is never taken from a form: it is the setting zone_delivery_fee, pushed to all zones by syncDeliveryFee().
 * A zone used by addresses can not be deleted (deactivate it instead).
 */
class ZoneService
{
    use ReordersRows;   // reorder(): drag and drop in the admin list

    private $zoneRepository;

    public function __construct(ZoneRepository $zoneRepository)
    {
        $this->zoneRepository = $zoneRepository;
    }

    protected function sortRepository()
    {
        return $this->zoneRepository;
    }

    public function listQuery()
    {
        return $this->zoneRepository->listQuery();
    }

    // the options of a list filter: [id => ['name', 'active']], active ones first (deleted ones left out)
    public function filterOptions(): array
    {
        return $this->zoneRepository->listQuery()->orderByDesc('is_active')->orderBy('sort_order')->orderBy('name')->get()
            ->mapWithKeys(fn ($zone) => [$zone->id => ['name' => $zone->name, 'active' => (bool) $zone->is_active]])->all();
    }

    public function findOne($id): Zone
    {
        return $this->zoneRepository->findOrFail($id);
    }

    // the zones a student can choose for an address
    public function activeZones(): Collection
    {
        return $this->zoneRepository->active();
    }

    public function activeZoneIds(): array
    {
        return $this->activeZones()->pluck('id')->all();
    }

    // $data: name, is_active; $deliveryFee = the current setting zone_delivery_fee; a new zone goes last
    public function create(array $data, float $deliveryFee): Zone
    {
        return $this->zoneRepository->create($this->zoneData($data) + [
            'delivery_fee' => $deliveryFee,
            'sort_order' => $this->nextSortOrder(),
        ]);
    }

    // delivery_fee and sort_order are kept
    public function update($id, array $data): Zone
    {
        $this->findOne($id);

        return $this->zoneRepository->update($this->zoneData($data), $id);
    }

    public function setActive($id, bool $active): Zone
    {
        $zone = $this->findOne($id);
        $zone->is_active = $active;
        $this->zoneRepository->save($zone);

        return $zone;
    }

    // called by SettingService when zone_delivery_fee changes
    public function syncDeliveryFee(float $fee): void
    {
        $this->zoneRepository->setAllDeliveryFees($fee);
    }

    // null = deleted, else the error message
    public function deleteOne($id): ?string
    {
        $zone = $this->findOne($id);
        if ($this->zoneRepository->isUsedByAddresses($zone->id)) {
            return __('messages.zones.in_use');
        }

        $zone->delete();
        return null;
    }

    private function zoneData(array $data): array
    {
        return [
            'name' => $data['name'],
            'is_active' => (bool) ($data['is_active'] ?? true),
        ];
    }
}
