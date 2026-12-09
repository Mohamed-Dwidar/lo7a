<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\AdminModule\database\Seeders\AdminModuleDatabaseSeeder;
use Modules\ExtraModule\database\Seeders\ExtraModuleDatabaseSeeder;
use Modules\OrderModule\database\Seeders\OrderModuleDatabaseSeeder;
use Modules\PaperModule\database\Seeders\PaperModuleDatabaseSeeder;
use Modules\PickupPointModule\database\Seeders\PickupPointModuleDatabaseSeeder;
use Modules\SettingModule\database\Seeders\SettingModuleDatabaseSeeder;
use Modules\ZoneModule\database\Seeders\ZoneModuleDatabaseSeeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            AdminModuleDatabaseSeeder::class,
            PickupPointModuleDatabaseSeeder::class,
            SettingModuleDatabaseSeeder::class,
            ZoneModuleDatabaseSeeder::class,   // after the settings (zone_delivery_fee)
            PaperModuleDatabaseSeeder::class,
            ExtraModuleDatabaseSeeder::class,
            OrderModuleDatabaseSeeder::class,   // order statuses (also seeded by their migration)
        ]);
    }
}
