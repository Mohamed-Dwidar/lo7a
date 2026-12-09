<?php

namespace Modules\PaperModule\database\Seeders;

use Illuminate\Database\Seeder;
use Modules\PaperModule\app\Repositories\PaperPriceRepository;
use Modules\PaperModule\app\Repositories\PaperSizeRepository;
use Modules\PaperModule\app\Repositories\PaperTypeRepository;

/**
 * Starting prices (EGP, 100 - 500): the size (by name, A0 - A4) sets the B&W base, each type adds 20 per place in the
 * type order (1st +0, 2nd +20, 3rd +40 ..., so a renamed type still gets prices), color = B&W + 25% (rounded to 5), both
 * at most 500. Other sizes are skipped. Safe to run again: a cell that already has a row is kept (admins' prices win).
 */
class PaperPricesSeeder extends Seeder
{
    // B&W price of a Plain print
    const SIZE_BASE = ['A4' => 100, 'A3' => 140, 'A2' => 200, 'A1' => 280, 'A0' => 360];

    // added to the size base per place in the type order
    const TYPE_STEP = 20;

    public function run(PaperTypeRepository $types, PaperSizeRepository $sizes, PaperPriceRepository $prices): void
    {
        $existing = $prices->allKeyed();

        foreach ($types->ordered()->values() as $place => $type) {
            foreach ($sizes->ordered() as $size) {
                if (! isset(self::SIZE_BASE[$size->name]) || $existing->has($type->id . '-' . $size->id)) {
                    continue;
                }
                $bw = min(500, self::SIZE_BASE[$size->name] + $place * self::TYPE_STEP);
                $color = min(500, (int) (round($bw * 1.25 / 5) * 5));
                $prices->put($type->id, $size->id, number_format($bw, 2, '.', ''), number_format($color, 2, '.', ''));
            }
        }
    }
}
