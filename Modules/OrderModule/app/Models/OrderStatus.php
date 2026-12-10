<?php

namespace Modules\OrderModule\app\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * An order status (seeded rows, OrderStatusesSeeder). Code always uses the keys below, never ids; labels come from
 * messages.order_statuses.<key>. color = hex of the badge / tracker, icon = a tabler icon name (without "ti-"),
 * student_step = its place in the student's tracker (1–4, null = shown as its own message), is_final = no change after it.
 * No soft deletes (fixed data that orders point to).
 */
class OrderStatus extends Model
{
    const FILES_RECEIVED = 'files_received';
    const PRINTING = 'printing';
    const OUT_FOR_DELIVERY = 'out_for_delivery';
    const DELIVERED = 'delivered';
    const NOT_COLLECTED = 'not_collected';
    const CANCELLED = 'cancelled';

    const KEYS = [self::FILES_RECEIVED, self::PRINTING, self::OUT_FOR_DELIVERY, self::DELIVERED, self::NOT_COLLECTED, self::CANCELLED];

    // no more work on the order: its files may be removed from the disk (OrderFilePurgeService)
    const CLOSED = [self::DELIVERED, self::NOT_COLLECTED, self::CANCELLED];

    protected $fillable = ['key', 'sort_order', 'color', 'icon', 'student_step', 'is_final'];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'student_step' => 'integer',
            'is_final' => 'boolean',
        ];
    }

    public function label(): string
    {
        return __('messages.order_statuses.' . $this->key);
    }

    // the color for a style attribute: only a 6-digit hex is used (anything else -> grey)
    public function cssColor(): string
    {
        return preg_match('/^#[0-9a-fA-F]{6}$/', (string) $this->color) ? $this->color : '#6b7280';
    }

    // $status->hasKey(OrderStatus::CANCELLED, …)
    public function hasKey(string ...$keys): bool
    {
        return in_array($this->key, $keys, true);
    }
}
