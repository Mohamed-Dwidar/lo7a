<?php

namespace Modules\ZoneModule\database\Seeders;

use Illuminate\Database\Seeder;

class ZoneModuleDatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([ZonesSeeder::class]);
    }
}
