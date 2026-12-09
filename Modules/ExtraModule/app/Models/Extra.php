<?php

namespace Modules\ExtraModule\app\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A paid extra. applies_to "file": price x boards of that file (pages x copies); "order": price once per order.
 * delivery_fee: added once to the order's delivery fee when any line uses it. Soft deleted.
 */
class Extra extends Model
{
    use SoftDeletes;

    const APPLIES_TO = ['file', 'order'];

    protected $fillable = ['name', 'price', 'delivery_fee', 'applies_to', 'is_active', 'sort_order'];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'delivery_fee' => 'decimal:2',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }
}
