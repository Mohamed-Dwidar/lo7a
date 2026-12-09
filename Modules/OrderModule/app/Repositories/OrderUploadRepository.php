<?php

namespace Modules\OrderModule\app\Repositories;

use Illuminate\Support\Collection;
use Illuminate\Support\LazyCollection;
use Modules\OrderModule\app\Models\OrderUpload;
use Prettus\Repository\Eloquent\BaseRepository;

class OrderUploadRepository extends BaseRepository
{
    public function model()
    {
        return OrderUpload::class;
    }

    public function createUpload(array $data): OrderUpload
    {
        return OrderUpload::create($data + ['created_at' => now()]);
    }

    public function save(OrderUpload $upload): bool
    {
        return $upload->save();
    }

    public function deleteUpload(OrderUpload $upload): void
    {
        $upload->delete();
    }

    // an upload of this student that no order uses yet
    public function findUnused(int $studentId, string $uuid): ?OrderUpload
    {
        return OrderUpload::where('student_id', $studentId)->where('uuid', $uuid)->whereNull('order_id')->first();
    }

    // [uuid => OrderUpload] of the student's unused uploads among $uuids; $lock: rows locked until the transaction ends
    public function unusedForStudent(int $studentId, array $uuids, bool $lock = false): Collection
    {
        if (! $uuids) {
            return collect();
        }
        $query = OrderUpload::where('student_id', $studentId)->whereIn('uuid', $uuids)->whereNull('order_id');
        if ($lock) {
            $query->lockForUpdate();
        }

        return $query->get()->keyBy('uuid');
    }

    // uploads without an order, created before $before (the cleanup command), one at a time
    public function staleUnused(\DateTimeInterface $before): LazyCollection
    {
        return OrderUpload::whereNull('order_id')->where('created_at', '<', $before)->orderBy('id')->lazyById(200);
    }
}
