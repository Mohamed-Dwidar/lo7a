<?php

namespace Modules\PaperModule\database\Seeders;

use Illuminate\Database\Seeder;
use Modules\PaperModule\app\Repositories\PaperSizeRepository;
use Modules\PaperModule\app\Repositories\PaperTypeRepository;
use Modules\PaperModule\app\Services\PaperSizeService;
use Modules\PaperModule\app\Services\PaperTypeService;

// The first paper types and the A sizes (their starting prices: PaperPricesSeeder). Safe to run again: an existing name is skipped.
class PaperSeeder extends Seeder
{
    const TYPES = ['Plain', 'Semi-glossy', 'Glossy'];

    const SIZES = [
        ['name' => 'A0', 'width_mm' => 841, 'height_mm' => 1189],
        ['name' => 'A1', 'width_mm' => 594, 'height_mm' => 841],
        ['name' => 'A2', 'width_mm' => 420, 'height_mm' => 594],
        ['name' => 'A3', 'width_mm' => 297, 'height_mm' => 420],
        ['name' => 'A4', 'width_mm' => 210, 'height_mm' => 297],
    ];

    public function run(PaperTypeService $typeService, PaperTypeRepository $types, PaperSizeService $sizeService, PaperSizeRepository $sizes): void
    {
        foreach (self::TYPES as $i => $name) {
            if (! $types->nameExists($name)) {
                $typeService->create(['name' => $name, 'is_active' => true, 'sort_order' => ($i + 1) * 10]);
            }
        }

        foreach (self::SIZES as $i => $size) {
            if (! $sizes->nameExists($size['name'])) {
                $sizeService->create($size + ['is_active' => true, 'sort_order' => ($i + 1) * 10]);
            }
        }
    }
}
