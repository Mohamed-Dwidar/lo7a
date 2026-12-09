<?php

namespace Modules\ExtraModule\database\Seeders;

use Illuminate\Database\Seeder;

class ExtraModuleDatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([ExtrasSeeder::class]);
    }
}
