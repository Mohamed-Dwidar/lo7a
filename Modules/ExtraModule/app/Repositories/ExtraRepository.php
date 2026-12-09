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
