<?php

namespace Modules\OrderModule\app\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\OrderModule\app\Models\Order;
use Modules\OrderModule\app\Models\OrderStatus;
use Modules\OrderModule\app\Repositories\OrderRepository;
use Modules\UserModule\app\Models\User;

/**
 * Frees the disk (super-admin): removes the files of closed orders (OrderStatus::CLOSED) whose last status change is older than
 * N days. Only the files go: the order and its file rows stay (purged_at / files_purged_at), with a note in the order's log.
 */
class OrderFilePurgeService
{
    const DEFAULT_DAYS = 30;

    public function __construct(
        private OrderRepository $orderRepository,
        private OrderUploadService $uploadService,
        private OrderStatusService $statusService,
        private OrderAdminService $orderAdminService,
    ) {}

    // ['total' => bytes of every order file kept, 'files' / 'size' / 'orders' => what purge($days) would remove]
    public function summary(int $days): array
    {
        [$files, $size, $orders] = $this->orderRepository->purgeableTotals($this->statusIds(), $this->before($days));

        return ['total' => $this->orderRepository->storedFilesSize(), 'files' => $files, 'size' => $size, 'orders' => $orders];
    }

    /**
     * ['files' => removed, 'size' => bytes, 'failed' => files that could not be deleted (kept, tried again next time)].
     * One transaction per order, so a run that is cut short (time limit) has finished the orders it did and can be run again.
     */
    public function purge(int $days, User $by): array
    {
        @set_time_limit(0);
        $before = $this->before($days);
        $result = ['files' => 0, 'size' => 0, 'failed' => 0];
        foreach ($this->orderRepository->purgeableOrderIds($this->statusIds(), $before) as $id) {
            DB::transaction(function () use ($id, $before, $by, &$result) {
                // read again, locked: an admin may have reopened it meanwhile
                $order = $this->orderRepository->findPurgeableLocked($id, $this->statusIds(), $before);
                if ($order) {
                    $this->purgeOrder($order, $by, $result);
                }
            });
        }

        return $result;
    }

    private function purgeOrder(Order $order, User $by, array &$result): void
    {
        $disk = $this->uploadService->disk();
        $count = 0;
        $size = 0;
        $left = 0;
        foreach ($order->files as $file) {
            if ($file->isPurged()) {
                continue;
            }
            // a file already missing counts as removed
            if ($disk->exists($file->path) && ! $disk->delete($file->path)) {
                $left++;
                continue;
            }
            $file->purged_at = now();
            $this->orderRepository->saveFile($file);
            $count++;
            $size += $file->size_bytes;
        }
        if ($left === 0) {
            $order->files_purged_at = now();
            $this->orderRepository->save($order);
        }
        if ($count > 0) {
            $this->orderAdminService->note($order, $by, __('messages.orders.admin.logs.purged', [
                'files' => trans_choice('messages.orders.files_count', $count, ['count' => $count]), 'size' => Str::fileSize($size)]));
        }
        $result['files'] += $count;
        $result['size'] += $size;
        $result['failed'] += $left;
    }

    private function statusIds(): array
    {
        return array_map(fn (string $key) => $this->statusService->idFor($key), OrderStatus::CLOSED);
    }

    private function before(int $days): Carbon
    {
        return Carbon::now()->subDays($days);
    }
}
