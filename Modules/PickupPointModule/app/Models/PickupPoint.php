<?php

namespace Modules\PickupPointModule\app\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

// A place where students pick up their printed boards (e.g. a college). Soft deleted.
class PickupPoint extends Model
{
    use SoftDeletes;

    protected $fillable = ['name', 'address', 'notes', 'lat', 'lng', 'delivery_fee', 'is_active', 'sort_order'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
            'lat' => 'decimal:7',
            'lng' => 'decimal:7',
            'delivery_fee' => 'decimal:2',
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
