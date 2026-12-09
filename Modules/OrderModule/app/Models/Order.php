<?php

namespace Modules\OrderModule\app\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\StudentModule\app\Models\Student;

/**
 * A student's order. Prices, names and the address are snapshots taken when it was placed (never read live prices here).
 * A money record: no soft deletes, never deleted (cancelled instead).
 * The status is a row of order_statuses (order_status_id); code reads and compares its key: $order->status === OrderStatus::PRINTING.
 */
class Order extends Model
{
    const PAYMENT_METHODS = ['cash', 'instapay', 'wallet'];
    const PAYMENT_UNPAID = 'unpaid';
    const PAYMENT_PAID = 'paid';

    const DESTINATION_PICKUP_POINT = 'pickup_point';
    const DESTINATION_ADDRESS = 'address';

    const DISCOUNT_COUPON = 'coupon';
    const DISCOUNT_REFERRAL = 'referral';

    // every column is written by OrderService only (never from a request as is)
    protected $guarded = ['id'];

    // the status row is tiny and needed wherever an order is shown
    protected $with = ['orderStatus'];

    protected function casts(): array
    {
        return [
            'delivery_at' => 'datetime',
            'needs_page_review' => 'boolean',
            'print_subtotal' => 'decimal:2',
            'extras_subtotal' => 'decimal:2',
            'base_amount' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'destination_fee' => 'decimal:2',
            'extras_delivery_fee' => 'decimal:2',
            'delivery_total' => 'decimal:2',
            'total' => 'decimal:2',
        ];
    }

    public function orderStatus(): BelongsTo
    {
        return $this->belongsTo(OrderStatus::class);
    }

    // the status key (read only: OrderService sets order_status_id through OrderStatusService)
    protected function status(): Attribute
    {
        return Attribute::get(fn () => $this->orderStatus?->key);
    }

    // Order::withStatus(OrderStatus::PRINTING, …)
    public function scopeWithStatus(Builder $query, string ...$keys): Builder
    {
        return $query->whereIn('order_status_id', OrderStatus::select('id')->whereIn('key', $keys));
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class)->withTrashed();
    }

    public function files(): HasMany
    {
        return $this->hasMany(OrderFile::class)->orderBy('id');
    }

    public function extras(): HasMany
    {
        return $this->hasMany(OrderExtra::class)->orderBy('id');
    }

    // the extras of the whole order (not of one file)
    public function orderExtras(): HasMany
    {
        return $this->hasMany(OrderExtra::class)->whereNull('order_file_id')->orderBy('id');
    }

    public function statusLogs(): HasMany
    {
        return $this->hasMany(OrderStatusLog::class)->orderBy('id');
    }

    public function canBeCancelledByStudent(): bool
    {
        return $this->status === OrderStatus::FILES_RECEIVED;
    }

    // pages x copies of every file
    public function boards(): int
    {
        return (int) $this->files->sum(fn (OrderFile $file) => $file->boards());
    }

    /**
     * The extras whose delivery fee is in extras_delivery_fee: [name => fee], each extra once (the "includes … handling"
     * line under Delivery). Empty when the order has no extras delivery fee (none used, or free delivery). Needs files.extras
     * and orderExtras loaded.
     */
    public function deliveryExtras(): array
    {
        if ((float) $this->extras_delivery_fee <= 0) {
            return [];
        }

        return $this->files->flatMap(fn (OrderFile $file) => $file->extras)->concat($this->orderExtras)
            ->filter(fn (OrderExtra $extra) => (float) $extra->delivery_fee > 0)
            ->unique(fn (OrderExtra $extra) => $extra->extra_id ?? 'name:' . $extra->name)
            ->mapWithKeys(fn (OrderExtra $extra) => [$extra->name => (float) $extra->delivery_fee])
            ->all();
    }
}
