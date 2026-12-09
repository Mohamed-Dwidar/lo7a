<?php

namespace Modules\PaperModule\app\Repositories;

use Illuminate\Support\Collection;
use Modules\PaperModule\app\Models\PaperPrice;
use Prettus\Repository\Eloquent\BaseRepository;

class PaperPriceRepository extends BaseRepository
{
    public function model()
    {
        return PaperPrice::class;
    }

    // every cell, keyed "typeId-sizeId"
    public function allKeyed(): Collection
    {
        return PaperPrice::all()->keyBy(fn ($price) => $price->paper_type_id . '-' . $price->paper_size_id);
    }

    public function put(int $typeId, int $sizeId, ?string $bw, ?string $color): void
    {
        PaperPrice::updateOrCreate(
            ['paper_type_id' => $typeId, 'paper_size_id' => $sizeId],
            ['price_bw' => $bw, 'price_color' => $color],
        );
    }

    public function remove(int $typeId, int $sizeId): void
    {
        PaperPrice::where('paper_type_id', $typeId)->where('paper_size_id', $sizeId)->delete();
    }
}
