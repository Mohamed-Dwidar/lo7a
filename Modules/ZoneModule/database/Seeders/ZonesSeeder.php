<?php

namespace Modules\ZoneModule\database\Seeders;

use Illuminate\Database\Seeder;
use Modules\SettingModule\app\Services\SettingService;
use Modules\ZoneModule\app\Repositories\ZoneRepository;
use Modules\ZoneModule\app\Services\ZoneService;

/**
 * The areas of Alexandria, roughly west to east along the coast, then inland. Each gets the setting zone_delivery_fee
 * (run after SettingModuleDatabaseSeeder). Safe to run again: a zone whose name exists is skipped.
 */
class ZonesSeeder extends Seeder
{
    const AREAS = [
        // west
        'Agami', 'Bitash', 'Hanoville', 'Dekheila', 'El Max', 'Wardian',
        // centre / old city
        'Anfoushi', 'Ras El Tin', 'Gomrok', 'Mansheya', 'Attarin', 'Kom El Dikka', 'Raml Station', 'Azarita',
        'Moharam Bek', 'Karmouz', 'Bab Sharqi', 'Hadara',
        // middle (coast)
        'Shatby', 'Camp Shezar', 'Ibrahimia', 'Sporting', 'Cleopatra', 'Sidi Gaber', 'Mustafa Kamel', 'Rushdy',
        'Kafr Abdo', 'Stanley', 'Bolkly', 'Saba Pasha', 'Zizinia', 'San Stefano', 'Louran', 'Janaklis', 'Gleem', 'Tharwat',
        // middle (inland)
        'Smouha', 'Sidi Bishr', 'Victoria', 'Seyouf', 'Nozha', 'Ezbet Saad',
        // east
        'Miami', 'Asafra', 'Mandara', 'Montaza', 'Maamoura', 'Abu Qir',
        // south / outskirts
        'Amreya', 'King Mariout', 'Borg El Arab',
    ];

    public function run(ZoneService $service, ZoneRepository $zones, SettingService $settings): void
    {
        $fee = (float) $settings->get('zone_delivery_fee');

        foreach (self::AREAS as $name) {
            if (! $zones->nameExists($name)) {
                $service->create(['name' => $name, 'is_active' => true], $fee);
            }
        }
    }
}
