<?php

namespace App\Repositories\Concerns;

/**
 * Queries of a table with a `sort_order` column (drag and drop in the admin list), for a prettus repository.
 * Ties are broken by name, then id. Soft-deleted rows are left out (default scope).
 */
trait SortOrderQueries
{
    // [id => sort_order] of these rows
    public function sortOrders(array $ids): array
    {
        $model = $this->model();

        return array_map('intval', $model::whereIn('id', $ids)->pluck('sort_order', 'id')->all());
    }

    // every row gets 10, 20, 30 ... in its current order
    public function renumberAll(): void
    {
        $model = $this->model();
        $model::orderBy('sort_order')->orderBy('name')->orderBy('id')->pluck('id')->each(function ($id, $i) {
            $this->setSortOrder($id, ($i + 1) * 10);
        });
    }

    public function setSortOrder(int $id, int $sortOrder): void
    {
        $model = $this->model();
        $model::whereKey($id)->update(['sort_order' => $sortOrder]);
    }

    public function maxSortOrder(): int
    {
        $model = $this->model();

        return (int) $model::max('sort_order');
    }
}
