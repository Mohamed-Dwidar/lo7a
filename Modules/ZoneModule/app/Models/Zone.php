<?php

namespace Modules\ZoneModule\app\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

// A delivery zone (area of the city). delivery_fee is hidden from every screen for now. Soft deleted.
class Zone extends Model
{
    use SoftDeletes;

    protected $fillable = ['name', 'delivery_fee', 'is_active', 'sort_order'];

    protected function casts(): array
    {
        return [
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
