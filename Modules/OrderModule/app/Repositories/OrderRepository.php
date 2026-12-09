<?php

namespace Modules\OrderModule\app\Repositories;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Modules\OrderModule\app\Models\Order;
use Modules\OrderModule\app\Models\OrderExtra;
use Modules\OrderModule\app\Models\OrderFile;
use Modules\OrderModule\app\Models\OrderStatusLog;
use Prettus\Repository\Eloquent\BaseRepository;

class OrderRepository extends BaseRepository
{
    public function model()
    {
        return Order::class;
    }

    public function createOrder(array $data): Order
    {
        return Order::create($data);
    }

    public function save(Order $order): bool
    {
        return $order->save();
    }

    public function createFile(Order $order, array $data): OrderFile
    {
        return $order->files()->create($data);
    }

    public function createExtra(Order $order, array $data): OrderExtra
    {
        return $order->extras()->create($data);
    }

    public function createLog(Order $order, array $data): OrderStatusLog
    {
        return $order->statusLogs()->create($data + ['created_at' => now()]);
    }

    // the student's orders, newest first, with their files
    public function paginateForStudent(int $studentId, int $perPage = 12): LengthAwarePaginator
    {
        return Order::where('student_id', $studentId)->with('files')->latest('id')->paginate($perPage);
    }

    // one order of this student (null when it is not his)
    public function findForStudent(int $studentId, int $id): ?Order
    {
        return Order::where('student_id', $studentId)->with(['files.extras', 'orderExtras', 'statusLogs.toStatus'])->find($id);
    }

    // one file of one order of this student (null when the order or the file is not his)
    public function findFileForStudent(int $studentId, int $orderId, int $fileId): ?OrderFile
    {
        return OrderFile::where('order_id', $orderId)
            ->whereIn('order_id', Order::select('id')->where('student_id', $studentId))
            ->find($fileId);
    }

    public function findForStudentLocked(int $studentId, int $id): ?Order
    {
        return Order::where('student_id', $studentId)->lockForUpdate()->find($id);
    }
}
