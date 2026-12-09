<?php

namespace Modules\ExtraModule\app\Repositories;

use App\Repositories\Concerns\SortOrderQueries;
use Modules\ExtraModule\app\Models\Extra;
use Prettus\Repository\Eloquent\BaseRepository;

class ExtraRepository extends BaseRepository
{
    use SortOrderQueries;

    public function model()
    {
        return Extra::class;
    }

    public function listQuery()
    {
        return Extra::query();
    }

    // the active extras, in their sort order (the order screen)
    public function active(): \Illuminate\Support\Collection
    {
        return Extra::active()->ordered()->get();
    }

    public function findOrFail($id): Extra
    {
        return Extra::findOrFail($id);
    }

    public function nameExists(string $name): bool
    {
        return Extra::where('name', $name)->exists();
    }

    public function save(Extra $extra): bool
    {
        return $extra->save();
    }
}
