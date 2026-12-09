<?php

namespace Modules\PaperModule\app\Services;

use Illuminate\Support\Facades\DB;
use Modules\PaperModule\app\Repositories\PaperPriceRepository;

/**
 * The price matrix: rows = paper types, columns = paper sizes, each cell a black & white and a color price.
 * An empty price = that option is not available; a cell with both empty has no row.
 */
class PaperPriceService
{
    private $paperPriceRepository;

    private $paperTypeService;

    private $paperSizeService;

    public function __construct(PaperPriceRepository $paperPriceRepository, PaperTypeService $paperTypeService, PaperSizeService $paperSizeService)
    {
        $this->paperPriceRepository = $paperPriceRepository;
        $this->paperTypeService = $paperTypeService;
        $this->paperSizeService = $paperSizeService;
    }

    // ['types' => Collection, 'sizes' => Collection, 'prices' => Collection keyed "typeId-sizeId"]
    public function matrix(): array
    {
        return [
            'types' => $this->paperTypeService->ordered(),
            'sizes' => $this->paperSizeService->ordered(),
            'prices' => $this->paperPriceRepository->allKeyed(),
        ];
    }

    /**
     * $prices = [typeId => [sizeId => ['bw' => ?, 'color' => ?]]] (validated). Every (type, size) pair of the matrix is
     * saved: a pair missing from $prices is emptied. Deleted / unknown ids are ignored.
     */
    public function saveMatrix(array $prices): void
    {
        $types = $this->paperTypeService->ordered()->pluck('id');
        $sizes = $this->paperSizeService->ordered()->pluck('id');

        DB::transaction(function () use ($prices, $types, $sizes) {
            foreach ($types as $typeId) {
                foreach ($sizes as $sizeId) {
                    $cell = $prices[$typeId][$sizeId] ?? [];
                    $bw = $this->price($cell['bw'] ?? null);
                    $color = $this->price($cell['color'] ?? null);
                    if ($bw === null && $color === null) {
                        $this->paperPriceRepository->remove($typeId, $sizeId);
                    } else {
                        $this->paperPriceRepository->put($typeId, $sizeId, $bw, $color);
                    }
                }
            }
        });
    }

    private function price($value): ?string
    {
        return $value === null || $value === '' ? null : number_format((float) $value, 2, '.', '');
    }
}
