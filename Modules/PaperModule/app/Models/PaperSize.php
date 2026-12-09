<?php

namespace Modules\PaperModule\app\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

// A paper size (A0 .. A4), with its size in mm when known. Soft deleted.
class PaperSize extends Model
{
    use SoftDeletes;

    protected $fillable = ['name', 'width_mm', 'height_mm', 'is_active', 'sort_order'];

    protected function casts(): array
    {
        return [
            'width_mm' => 'integer',
            'height_mm' => 'integer',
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
