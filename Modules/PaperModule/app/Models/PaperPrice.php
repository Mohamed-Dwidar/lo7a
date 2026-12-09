<?php

namespace Modules\PaperModule\app\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// One cell of the price matrix. A null price = that option is not available for this (type, size).
class PaperPrice extends Model
{
    protected $fillable = ['paper_type_id', 'paper_size_id', 'price_bw', 'price_color'];

    protected function casts(): array
    {
        return [
            'price_bw' => 'decimal:2',
            'price_color' => 'decimal:2',
        ];
    }

    public function paperType(): BelongsTo
    {
        return $this->belongsTo(PaperType::class)->withTrashed();
    }

    public function paperSize(): BelongsTo
    {
        return $this->belongsTo(PaperSize::class)->withTrashed();
    }
}
