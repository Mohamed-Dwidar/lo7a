<?php

namespace Modules\OrderModule\app\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\UserModule\app\Models\User;

/**
 * One money movement of an order (never edited or deleted): a payment from the student or a refund to them. amount is always
 * positive; method = the order's payment method at that moment. Written only by OrderAdminService, with orders.paid_amount.
 */
class OrderPayment extends Model
{
    const UPDATED_AT = null;

    const TYPE_PAYMENT = 'payment';
    const TYPE_REFUND = 'refund';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'created_at' => 'datetime'];
    }

    public function isRefund(): bool
    {
        return $this->type === self::TYPE_REFUND;
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
