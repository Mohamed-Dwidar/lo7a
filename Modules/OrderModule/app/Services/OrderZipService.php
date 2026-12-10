<?php

namespace Modules\OrderModule\app\Services;

use Illuminate\Support\Str;
use Modules\OrderModule\app\Models\Order;
use Modules\OrderModule\app\Models\OrderFile;
use RuntimeException;
use ZipArchive;

/**
 * All the files of an order as one ZIP: "01-<name>", "02-<name>" … + specs.txt (what to print). Built as a temporary file on
 * the private disk (order_zips/), which the response deletes once sent; leftovers of broken downloads go after a day.
 * The files are stored, not compressed (PDF / JPG / PNG are compressed already).
 */
class OrderZipService
{
    const FOLDER = 'order_zips';

    public function __construct(private OrderUploadService $uploadService) {}

    // the path of the ZIP, null when the order has no file left on the disk. Needs files.extras and orderExtras loaded.
    public function build(Order $order): ?string
    {
        $disk = $this->uploadService->disk();
        $files = $order->files->values();
        $available = $files->filter(fn (OrderFile $file) => ! $file->isPurged() && $disk->exists($file->path));
        if ($available->isEmpty()) {
            return null;
        }

        $this->cleanup();
        $disk->makeDirectory(self::FOLDER);
        $path = $disk->path(self::FOLDER . '/' . Str::uuid() . '.zip');
        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::EXCL) !== true) {
            throw new RuntimeException('Could not create the ZIP of order ' . $order->id);
        }
        foreach ($available as $index => $file) {
            $name = $this->entryName($index, $file);
            $zip->addFile($disk->path($file->path), $name);
            $zip->setCompressionName($name, ZipArchive::CM_STORE);
        }
        $zip->addFromString('specs.txt', $this->specs($order, $available->keys()->all()));
        if (! $zip->close()) {
            throw new RuntimeException('Could not write the ZIP of order ' . $order->id);
        }

        return $path;
    }

    // "01-plan.pdf": the number keeps the names unique and in the order's order; no folders or control characters in it
    private function entryName(int $index, OrderFile $file): string
    {
        $name = trim(preg_replace('#[\\\\/:*?"<>|\x00-\x1F]+#', '_', $file->original_name), ' .');

        return sprintf('%02d-%s', $index + 1, $name !== '' ? $name : 'file');
    }

    // $available: the indexes of the files that are in the ZIP
    private function specs(Order $order, array $available): string
    {
        $text = fn (string $key, array $replace = []) => __('messages.orders.' . $key, $replace);
        $lines = [
            $text('attributes.code') . ': ' . $order->code,
            $text('show.time') . ': ' . Str::dateTime($order->delivery_at),
            $text('show.delivery') . ': ' . $this->destination($order),
            $text('show.recipient') . ': ' . $order->recipient_name . ' - ' . $order->recipient_phone,
        ];
        if ($order->notes) {
            $lines[] = $text('show.notes') . ': ' . $order->notes;
        }
        if ($order->orderExtras->isNotEmpty()) {
            $lines[] = $text('show.extras') . ': ' . $order->orderExtras->pluck('name')->implode(', ');
        }

        foreach ($order->files->values() as $index => $file) {
            $lines[] = '';
            $lines[] = $this->entryName($index, $file) . (in_array($index, $available, true) ? '' : ' (' . $text('show.file_removed') . ')');
            $lines[] = '  ' . $text('attributes.paper_type') . ': ' . $file->paper_type_name;
            $lines[] = '  ' . $text('attributes.paper_size') . ': ' . $file->paper_size_name;
            $lines[] = '  ' . $text('attributes.color_mode') . ': ' . $text('color_modes.' . $file->color_mode);
            $lines[] = '  ' . $text('attributes.pages') . ': ' . $file->pages . ($file->pages_verified ? '' : ' (' . $text('admin.unverified') . ')');
            $lines[] = '  ' . $text('attributes.copies') . ': ' . $file->copies;
            $lines[] = '  ' . $text('summary.boards') . ': ' . $file->boards();
            $lines[] = '  ' . $text('summary.extras') . ': ' . ($file->extras->pluck('name')->implode(', ') ?: '-');
        }

        return implode("\r\n", $lines) . "\r\n";
    }

    private function destination(Order $order): string
    {
        if ($order->destination_type === Order::DESTINATION_PICKUP_POINT) {
            return (string) $order->pickup_point_name;
        }
        $part = fn (string $key, $value) => $value ? __('messages.account.address_line.' . $key, ['value' => $value]) : null;

        return collect([$order->street, $part('building', $order->building), $part('floor', $order->floor),
            $part('apartment', $order->apartment), $order->zone_name, $order->landmark])->filter()->implode(', ');
    }

    private function cleanup(): void
    {
        $disk = $this->uploadService->disk();
        foreach ($disk->files(self::FOLDER) as $file) {
            if ($disk->lastModified($file) < now()->subDay()->getTimestamp()) {
                $disk->delete($file);
            }
        }
    }
}
