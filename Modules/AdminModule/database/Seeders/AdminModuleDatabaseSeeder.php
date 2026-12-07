<?php

namespace Modules\AdminModule\database\Seeders;

use Illuminate\Database\Seeder;

class AdminModuleDatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([PermissionsSeeder::class, SuperAdminSeeder::class]);
    }
}
