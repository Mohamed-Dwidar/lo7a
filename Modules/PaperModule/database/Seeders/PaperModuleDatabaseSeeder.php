<?php

namespace Modules\PaperModule\database\Seeders;

use Illuminate\Database\Seeder;

class PaperModuleDatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([PaperSeeder::class, PaperPricesSeeder::class]);
    }
}
