<?php

namespace App\Services\Concerns;

use Illuminate\Support\Facades\DB;

/**
 * Drag and drop order of an admin list (datatables.js data-reorder). The service gives its repository,
 * which uses App\Repositories\Concerns\SortOrderQueries.
 */
trait ReordersRows
{
    abstract protected function sortRepository();

    /**
     * $ids = the rows of the list page, in their new order. They swap the sort orders they already had,
     * so the rows on other pages / hidden by a filter keep their place. Equal sort orders are renumbered first.
     */
    public function reorder(array $ids): void
    {
        $ids = array_map('intval', $ids);
        $repository = $this->sortRepository();

        DB::transaction(function () use ($ids, $repository) {
            $current = $repository->sortOrders($ids);
            if (count(array_unique($current)) < count($ids)) {
                $repository->renumberAll();
                $current = $repository->sortOrders($ids);
            }

            $slots = array_values($current);
            sort($slots);
            foreach ($ids as $i => $id) {
                if ($current[$id] !== $slots[$i]) {
                    $repository->setSortOrder($id, $slots[$i]);
                }
            }
        });
    }

    // a new row goes last
    protected function nextSortOrder(): int
    {
        return $this->sortRepository()->maxSortOrder() + 10;
    }
}
