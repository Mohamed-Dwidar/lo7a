<?php

namespace Modules\ExtraModule\database\Seeders;

use Illuminate\Database\Seeder;
use Modules\ExtraModule\app\Repositories\ExtraRepository;
use Modules\ExtraModule\app\Services\ExtraService;

// The first extra. Price 0: an admin sets it. Safe to run again: an existing name is skipped.
class ExtrasSeeder extends Seeder
{
    const EXTRAS = [
        ['name' => 'Foam board mounting', 'applies_to' => 'file', 'price' => 0, 'delivery_fee' => 0],
    ];

    public function run(ExtraService $service, ExtraRepository $extras): void
    {
        foreach (self::EXTRAS as $i => $extra) {
            if (! $extras->nameExists($extra['name'])) {
                $service->create($extra + ['is_active' => true, 'sort_order' => ($i + 1) * 10]);
            }
        }
    }
}
