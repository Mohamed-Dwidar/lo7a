<?php

namespace Modules\PaperModule\app\Repositories;

use App\Repositories\Concerns\SortOrderQueries;
use Illuminate\Support\Collection;
use Modules\PaperModule\app\Models\PaperPrice;
use Modules\PaperModule\app\Models\PaperSize;
use Prettus\Repository\Eloquent\BaseRepository;

class PaperSizeRepository extends BaseRepository
{
    use SortOrderQueries;

    public function model()
    {
        return PaperSize::class;
    }

    public function listQuery()
    {
        return PaperSize::query();
    }

    public function findOrFail($id): PaperSize
    {
        return PaperSize::findOrFail($id);
    }

    // every size that is not deleted, in its sort order (the price matrix)
    public function ordered(): Collection
    {
        return PaperSize::ordered()->get();
    }

    public function isUsedInPrices(int $id): bool
    {
        return PaperPrice::where('paper_size_id', $id)->exists();
    }

    public function nameExists(string $name): bool
    {
        return PaperSize::where('name', $name)->exists();
    }

    public function save(PaperSize $paperSize): bool
    {
        return $paperSize->save();
    }
}
