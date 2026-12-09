<?php

namespace Modules\OrderModule\database\Seeders;

use Illuminate\Database\Seeder;

class OrderModuleDatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([OrderStatusesSeeder::class]);
    }
}
