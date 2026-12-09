<?php

namespace Modules\SettingModule\database\Seeders;

use Illuminate\Database\Seeder;
use Modules\SettingModule\app\Services\SettingService;

// The default of every setting (SettingService::DEFINITIONS). Safe to run again: saved values are kept.
class SettingModuleDatabaseSeeder extends Seeder
{
    public function run(SettingService $service): void
    {
        $service->seedDefaults();
    }
}
