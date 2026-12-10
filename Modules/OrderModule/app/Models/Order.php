<?php

namespace Modules\OrderModule\app\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use Modules\StudentModule\app\Models\Student;

/**
 * A student's order. Prices, names and the address are snapshots taken when it was placed (never read live prices here).
 * A money record: no soft deletes, never deleted (cancelled instead).
 * discount_type / _rate / _max = the rule of the applied discount (a page fix recalculates the discount from it). admin_notes: internal.
 * paid_amount = payments - refunds of order_payments, kept in the same transaction (null = nothing paid, or all given back); the payment state is derived from it and the total (paymentState()), never stored.
 * The status is a row of order_statuses (order_status_id); code reads and compares its key: $order->status === OrderStatus::PRINTING.
 */
class Order extends Model
{
    const PAYMENT_METHODS = ['cash', 'instapay', 'wallet'];

    // paymentState(): derived, not a column
    const PAYMENT_UNPAID = 'unpaid';   // no paid_amount
    const PAYMENT_PAID = 'paid';       // paid_amount = total
    const PAYMENT_DUE = 'due';         // paid less than the total (it went up after the payment)
    const PAYMENT_REFUND = 'refund';   // paid more than the total (it went down), or a cancelled order that was paid
    const PAYMENT_STATES = [self::PAYMENT_UNPAID, self::PAYMENT_PAID, self::PAYMENT_DUE, self::PAYMENT_REFUND];

    const DESTINATION_PICKUP_POINT = 'pickup_point';
    const DESTINATION_ADDRESS = 'address';

    const DISCOUNT_COUPON = 'coupon';
    const DISCOUNT_REFERRAL = 'referral';

    // every column is written by OrderService only (never from a request as is)
    protected $guarded = ['id'];

    // internal: never in a JSON answer
    protected $hidden = ['admin_notes'];

    // the status row is tiny and needed wherever an order is shown
    protected $with = ['orderStatus'];

    protected function casts(): array
    {
        return [
            'delivery_at' => 'datetime',
            'needs_page_review' => 'boolean',
            'files_purged_at' => 'datetime',
            'discount_rate' => 'decimal:2',
            'discount_max' => 'decimal:2',
            'print_subtotal' => 'decimal:2',
            'extras_subtotal' => 'decimal:2',
            'base_amount' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'destination_fee' => 'decimal:2',
            'extras_delivery_fee' => 'decimal:2',
            'delivery_total' => 'decimal:2',
            'total' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'paid_at' => 'datetime',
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

    // the ledger: every payment and refund
    public function payments(): HasMany
    {
        return $this->hasMany(OrderPayment::class)->orderBy('id');
    }

    public function statusLogs(): HasMany
    {
        return $this->hasMany(OrderStatusLog::class)->orderBy('id');
    }

    // the delivery time has passed and there is still work to do (status not final)
    public function isLate(): bool
    {
        return ! $this->orderStatus->is_final && $this->delivery_at->isPast();
    }

    public function canBeCancelledByStudent(): bool
    {
        return $this->status === OrderStatus::FILES_RECEIVED;
    }

    public function paymentState(): string
    {
        if ($this->paid_amount === null) {
            return self::PAYMENT_UNPAID;
        }

        return [-1 => self::PAYMENT_DUE, 0 => self::PAYMENT_PAID, 1 => self::PAYMENT_REFUND][$this->paymentDifference() <=> 0.0];
    }

    // fully paid: nothing left to pay (a refund may be owed)
    public function isPaid(): bool
    {
        return $this->paid_amount !== null && $this->paymentDifference() >= 0;
    }

    // what the student still has to pay: the total, or the rest after a payment
    public function amountDue(): float
    {
        return $this->paid_amount === null ? (float) $this->total : max(0.0, -$this->paymentDifference());
    }

    // what to give back to the student: what was paid over the total, or all of it once cancelled
    public function refundAmount(): float
    {
        return max(0.0, $this->paymentDifference());
    }

    // "Paid", "Unpaid", "Paid 30.00 EGP · Due 20.00 EGP", "Paid 50.00 EGP · Refund 20.00 EGP" (an amount never wraps)
    public function paymentLabel(): string
    {
        $state = $this->paymentState();
        if (! in_array($state, [self::PAYMENT_DUE, self::PAYMENT_REFUND], true)) {
            return __('orders.payment_statuses.' . $state);
        }
        $money = fn ($amount) => str_replace(' ', "\u{00A0}", Str::money($amount));

        return __('orders.payment_amounts.' . $state, ['paid' => $money($this->paid_amount), 'amount' => $money(abs($this->paymentDifference()))]);
    }

    // paid - what the order costs (0 without a payment). A cancelled order costs nothing: all that was paid goes back.
    private function paymentDifference(): float
    {
        $cost = $this->status === OrderStatus::CANCELLED ? 0.0 : (float) $this->total;

        return $this->paid_amount === null ? 0.0 : round((float) $this->paid_amount - $cost, 2);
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
