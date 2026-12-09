<?php

namespace Modules\PaperModule\app\Services;

use App\Services\Concerns\ReordersRows;
use Illuminate\Support\Collection;
use Modules\PaperModule\app\Models\PaperSize;
use Modules\PaperModule\app\Repositories\PaperSizeRepository;

/**
 * Paper sizes (admin screen, can:pricing). A size used in the price matrix can not be deleted (deactivate it instead).
 */
class PaperSizeService
{
    use ReordersRows;   // reorder(): drag and drop in the admin list

    private $paperSizeRepository;

    public function __construct(PaperSizeRepository $paperSizeRepository)
    {
        $this->paperSizeRepository = $paperSizeRepository;
    }

    protected function sortRepository()
    {
        return $this->paperSizeRepository;
    }

    public function listQuery()
    {
        return $this->paperSizeRepository->listQuery();
    }

    public function findOne($id): PaperSize
    {
        return $this->paperSizeRepository->findOrFail($id);
    }

    // every size that is not deleted (active or not), in its sort order
    public function ordered(): Collection
    {
        return $this->paperSizeRepository->ordered();
    }

    // $data: name, width_mm, height_mm, is_active, sort_order (optional: not on the admin form, a new size goes last)
    public function create(array $data): PaperSize
    {
        return $this->paperSizeRepository->create($this->fields($data) + ['sort_order' => (int) ($data['sort_order'] ?? $this->nextSortOrder())]);
    }

    // sort_order is kept
    public function update($id, array $data): PaperSize
    {
        $this->findOne($id);

        return $this->paperSizeRepository->update($this->fields($data), $id);
    }

    public function setActive($id, bool $active): PaperSize
    {
        $paperSize = $this->findOne($id);
        $paperSize->is_active = $active;
        $this->paperSizeRepository->save($paperSize);

        return $paperSize;
    }

    // null = deleted, else the error message
    public function deleteOne($id): ?string
    {
        $paperSize = $this->findOne($id);
        if ($this->paperSizeRepository->isUsedInPrices($paperSize->id)) {
            return __('messages.paper_sizes.in_use');
        }

        $paperSize->delete();
        return null;
    }

    private function fields(array $data): array
    {
        return [
            'name' => $data['name'],
            'width_mm' => $data['width_mm'] ?? null,
            'height_mm' => $data['height_mm'] ?? null,
            'is_active' => (bool) ($data['is_active'] ?? true),
        ];
    }
}
