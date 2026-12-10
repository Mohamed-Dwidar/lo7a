<?php

namespace Modules\OrderModule\app\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\OrderModule\app\Models\OrderFile;
use Modules\OrderModule\app\Models\OrderUpload;
use Modules\OrderModule\app\Repositories\OrderUploadRepository;
use Modules\OrderModule\app\Support\PdfPageCount;
use Modules\StudentModule\app\Models\Student;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Files uploaded on the New order screen, before the order exists. Private disk only (config('ordermodule.disk')):
 * order_uploads/{student_id}/{uuid}.{ext}; OrderService moves them to orders/{order_id}/ when the order is placed.
 * Pages: images = 1 (verified); PDFs = PdfPageCounter, or the browser count (unverified) when no counter could read it.
 * Uploads still without an order after config('ordermodule.upload_ttl_hours') are deleted by cleanup() (orders:clean-uploads).
 */
class OrderUploadService
{
    const EXTENSIONS = ['pdf', 'jpg', 'jpeg', 'png'];

    private $uploadRepository;

    private $pageCounter;

    public function __construct(OrderUploadRepository $uploadRepository, PdfPageCounter $pageCounter)
    {
        $this->uploadRepository = $uploadRepository;
        $this->pageCounter = $pageCounter;
    }

    public function disk()
    {
        return Storage::disk(config('ordermodule.disk', 'local'));
    }

    /**
     * Stores one validated file (type / size checked by the Form Request). $browserPages: the count pdf.js found in the
     * browser (used only when the server can't count). ValidationException (key `file`) for an encrypted / broken PDF.
     */
    public function store(Student $student, UploadedFile $file, ?int $browserPages): OrderUpload
    {
        $mime = (string) $file->getMimeType();
        $isPdf = $mime === 'application/pdf';
        $pages = 1;
        $verified = true;

        if ($isPdf) {
            $result = $this->pageCounter->count($file->getRealPath());
            if ($result->error !== null) {
                throw ValidationException::withMessages(['file' => __('messages.orders.upload.' . ($result->error === PdfPageCount::ENCRYPTED ? 'encrypted' : 'broken'))]);
            }
            if ($result->pages !== null) {
                $pages = $result->pages;
            } elseif ($browserPages !== null && $browserPages >= 1) {
                $pages = $browserPages;
                $verified = false;
            } else {
                throw ValidationException::withMessages(['file' => __('messages.orders.upload.pages_unknown')]);
            }
            if ($pages > (int) config('ordermodule.pdf.max_pages', 2000)) {
                throw ValidationException::withMessages(['file' => __('messages.orders.upload.too_many_pages', ['max' => config('ordermodule.pdf.max_pages', 2000)])]);
            }
        }

        $uuid = (string) Str::uuid();
        $extension = $isPdf ? 'pdf' : ($mime === 'image/png' ? 'png' : 'jpg');
        $path = $file->storeAs('order_uploads/' . $student->id, $uuid . '.' . $extension, ['disk' => config('ordermodule.disk', 'local')]);
        if ($path === false) {
            throw ValidationException::withMessages(['file' => __('messages.orders.upload.failed')]);
        }

        return $this->uploadRepository->createUpload([
            'student_id' => $student->id,
            'uuid' => $uuid,
            'original_name' => Str::limit($file->getClientOriginalName(), 250, ''),
            'path' => $path,
            'mime' => $mime,
            'size_bytes' => (int) $file->getSize(),
            'pages' => $pages,
            'pages_verified' => $verified,
        ]);
    }

    // the JSON the New order screen gets back
    public function toJson(OrderUpload $upload): array
    {
        return [
            'uuid' => $upload->uuid,
            'name' => $upload->original_name,
            'size' => $upload->size_bytes,
            'pages' => $upload->pages,
            'pages_verified' => $upload->pages_verified,
        ];
    }

    // removes an upload of this student that no order uses; false when there is none
    public function destroy(Student $student, string $uuid): bool
    {
        $upload = $this->uploadRepository->findUnused($student->id, $uuid);
        if (! $upload) {
            return false;
        }
        $this->disk()->delete($upload->path);
        $this->uploadRepository->deleteUpload($upload);

        return true;
    }

    // [uuid => OrderUpload] of the student's uploads among $uuids that no order uses; $lock inside the order transaction
    public function unusedFor(Student $student, array $uuids, bool $lock = false): Collection
    {
        $uuids = array_values(array_unique(array_filter(array_map('strval', $uuids))));

        return $this->uploadRepository->unusedForStudent($student->id, $uuids, $lock);
    }

    // moves the file to the order's folder and marks the upload as used; returns the new path
    public function attachToOrder(OrderUpload $upload, int $orderId): string
    {
        $target = 'orders/' . $orderId . '/' . basename($upload->path);
        if (! $this->disk()->move($upload->path, $target)) {
            throw new \RuntimeException('Could not move the upload ' . $upload->uuid);
        }
        $upload->path = $target;
        $upload->order_id = $orderId;
        $this->uploadRepository->save($upload);

        return $target;
    }

    // streams an order's file with its original name; null = it was removed (purged), missing on the disk -> 404
    public function downloadResponse(OrderFile $file): ?StreamedResponse
    {
        if ($file->isPurged()) {
            return null;
        }
        abort_unless($this->disk()->exists($file->path), 404);

        return $this->disk()->download($file->path, $file->original_name, ['Content-Type' => $file->mime]);
    }

    // moves a file back (a failed order); missing files are ignored
    public function moveBack(string $from, string $to): void
    {
        if ($this->disk()->exists($from)) {
            $this->disk()->move($from, $to);
        }
    }

    // deletes uploads without an order older than the TTL (file + row); returns how many
    public function cleanup(): int
    {
        $count = 0;
        $before = now()->subHours((int) config('ordermodule.upload_ttl_hours', 24));
        foreach ($this->uploadRepository->staleUnused($before) as $upload) {
            $this->disk()->delete($upload->path);
            $this->uploadRepository->deleteUpload($upload);
            $count++;
        }

        return $count;
    }
}
