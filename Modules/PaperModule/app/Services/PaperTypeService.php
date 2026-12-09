<?php

namespace Modules\PaperModule\app\Services;

use App\Services\Concerns\ReordersRows;
use Illuminate\Support\Collection;
use Modules\PaperModule\app\Models\PaperType;
use Modules\PaperModule\app\Repositories\PaperTypeRepository;

/**
 * Paper types (admin screen, can:pricing). A type used in the price matrix can not be deleted (deactivate it instead).
 */
class PaperTypeService
{
    use ReordersRows;   // reorder(): drag and drop in the admin list

    private $paperTypeRepository;

    public function __construct(PaperTypeRepository $paperTypeRepository)
    {
        $this->paperTypeRepository = $paperTypeRepository;
    }

    protected function sortRepository()
    {
        return $this->paperTypeRepository;
    }

    public function listQuery()
    {
        return $this->paperTypeRepository->listQuery();
    }

    public function findOne($id): PaperType
    {
        return $this->paperTypeRepository->findOrFail($id);
    }

    // every type that is not deleted (active or not), in its sort order
    public function ordered(): Collection
    {
        return $this->paperTypeRepository->ordered();
    }

    // $data: name, is_active, sort_order (optional: not on the admin form, a new type goes last)
    public function create(array $data): PaperType
    {
        return $this->paperTypeRepository->create($this->fields($data) + ['sort_order' => (int) ($data['sort_order'] ?? $this->nextSortOrder())]);
    }

    // sort_order is kept
    public function update($id, array $data): PaperType
    {
        $this->findOne($id);

        return $this->paperTypeRepository->update($this->fields($data), $id);
    }

    public function setActive($id, bool $active): PaperType
    {
        $paperType = $this->findOne($id);
        $paperType->is_active = $active;
        $this->paperTypeRepository->save($paperType);

        return $paperType;
    }

    // null = deleted, else the error message
    public function deleteOne($id): ?string
    {
        $paperType = $this->findOne($id);
        if ($this->paperTypeRepository->isUsedInPrices($paperType->id)) {
            return __('messages.paper_types.in_use');
        }

        $paperType->delete();
        return null;
    }

    private function fields(array $data): array
    {
        return [
            'name' => $data['name'],
            'is_active' => (bool) ($data['is_active'] ?? true),
        ];
    }
}
