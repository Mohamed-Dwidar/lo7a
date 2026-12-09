<?php

namespace Modules\PaperModule\app\Repositories;

use App\Repositories\Concerns\SortOrderQueries;
use Illuminate\Support\Collection;
use Modules\PaperModule\app\Models\PaperPrice;
use Modules\PaperModule\app\Models\PaperType;
use Prettus\Repository\Eloquent\BaseRepository;

class PaperTypeRepository extends BaseRepository
{
    use SortOrderQueries;

    public function model()
    {
        return PaperType::class;
    }

    public function listQuery()
    {
        return PaperType::query();
    }

    public function findOrFail($id): PaperType
    {
        return PaperType::findOrFail($id);
    }

    // every type that is not deleted, in its sort order (the price matrix)
    public function ordered(): Collection
    {
        return PaperType::ordered()->get();
    }

    public function isUsedInPrices(int $id): bool
    {
        return PaperPrice::where('paper_type_id', $id)->exists();
    }

    public function nameExists(string $name): bool
    {
        return PaperType::where('name', $name)->exists();
    }

    public function save(PaperType $paperType): bool
    {
        return $paperType->save();
    }
}
