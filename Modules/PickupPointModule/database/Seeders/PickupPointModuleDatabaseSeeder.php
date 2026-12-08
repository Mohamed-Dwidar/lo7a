<?php

namespace Modules\PickupPointModule\database\Seeders;

use Illuminate\Database\Seeder;

class PickupPointModuleDatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([PickupPointsSeeder::class]);
    }
}
