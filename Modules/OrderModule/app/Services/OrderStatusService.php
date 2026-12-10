<?php

namespace Modules\OrderModule\app\Services;

use Illuminate\Support\Collection;
use Modules\OrderModule\app\Models\OrderStatus;
use Modules\OrderModule\app\Repositories\OrderStatusRepository;
use RuntimeException;

/**
 * The order statuses, read once per request (a singleton, see OrderModuleServiceProvider). Callers pass keys
 * (OrderStatus::FILES_RECEIVED …) and get the row / id; ids are never written in code.
 */
class OrderStatusService
{
    private ?Collection $statuses = null;

    public function __construct(private OrderStatusRepository $statusRepository) {}

    // key => OrderStatus, in sort order
    public function all(): Collection
    {
        return $this->statuses ??= $this->statusRepository->allOrdered()->keyBy('key');
    }

    public function find(string $key): OrderStatus
    {
        return $this->all()->get($key) ?? throw new RuntimeException("Unknown order status [{$key}].");
    }

    public function idFor(string $key): int
    {
        return $this->find($key)->id;
    }

    // the ids of the statuses with work left to do (not final: files received, printing, out for delivery)
    public function activeIds(): array
    {
        return $this->all()->where('is_final', false)->pluck('id')->values()->all();
    }

    // the student's tracker steps (student_step 1..4), in step order
    public function trackerSteps(): Collection
    {
        return $this->all()->filter(fn (OrderStatus $status) => $status->student_step !== null)->sortBy('student_step')->values();
    }
}
