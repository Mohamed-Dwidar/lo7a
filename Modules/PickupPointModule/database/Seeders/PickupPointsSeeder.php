<?php

namespace Modules\PickupPointModule\database\Seeders;

use Illuminate\Database\Seeder;
use Modules\PickupPointModule\app\Repositories\PickupPointRepository;
use Modules\PickupPointModule\app\Services\PickupPointService;

// The first colleges (Alexandria). Safe to run again: a point whose name already exists is skipped.
class PickupPointsSeeder extends Seeder
{
    const COLLEGES = [
        ['name' => 'Alex Engineering', 'address' => 'Shatby'],
        ['name' => 'Arab Academy', 'address' => 'Abu Qir'],
        ['name' => 'Fine Arts', 'address' => 'Gleem'],
        ['name' => 'Pharos University', 'address' => 'Alexandria'],
    ];

    public function run(PickupPointService $service, PickupPointRepository $points): void
    {
        foreach (self::COLLEGES as $i => $college) {
            if ($points->nameExists($college['name'])) {
                continue;
            }
            $service->create($college + ['is_active' => true, 'sort_order' => ($i + 1) * 10]);
        }
    }
}
