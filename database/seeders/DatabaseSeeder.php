<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\AdminModule\database\Seeders\AdminModuleDatabaseSeeder;
use Modules\PickupPointModule\database\Seeders\PickupPointModuleDatabaseSeeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([AdminModuleDatabaseSeeder::class, PickupPointModuleDatabaseSeeder::class]);
    }
}
