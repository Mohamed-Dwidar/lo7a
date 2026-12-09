<?php

namespace Modules\OrderModule\app\Repositories;

use Illuminate\Support\Collection;
use Modules\OrderModule\app\Models\OrderStatus;
use Prettus\Repository\Eloquent\BaseRepository;

class OrderStatusRepository extends BaseRepository
{
    public function model()
    {
        return OrderStatus::class;
    }

    // every status, in sort order
    public function allOrdered(): Collection
    {
        return OrderStatus::orderBy('sort_order')->orderBy('id')->get();
    }
}
