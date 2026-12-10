<?php

namespace Modules\OrderModule\app\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\UserModule\app\Models\User;

// One file of an order: specs + price snapshot. unit_price is per page; every page x copy is a board.
class OrderFile extends Model
{
    const COLOR_MODES = ['bw', 'color'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'pages' => 'integer',
            'copies' => 'integer',
            'size_bytes' => 'integer',
            'pages_verified' => 'boolean',
            'printed_at' => 'datetime',
            'purged_at' => 'datetime',
            'unit_price' => 'decimal:2',
            'print_total' => 'decimal:2',
            'extras_total' => 'decimal:2',
            'line_total' => 'decimal:2',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    // the admin who switched "Printed" on
    public function printedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'printed_by');
    }

    // the file was removed from the disk (OrderFilePurgeService); the row and its prices stay
    public function isPurged(): bool
    {
        return $this->purged_at !== null;
    }

    public function extras(): HasMany
    {
        return $this->hasMany(OrderExtra::class)->orderBy('id');
    }

    public function boards(): int
    {
        return $this->pages * $this->copies;
    }

    // the file-type icon of every file display (orders.js fileIcon() does the same): image -> ti-photo, else the PDF icon
    public function iconClass(): string
    {
        return str_starts_with((string) $this->mime, 'image/') ? 'ti-photo' : 'ti-file-text';
    }
}
