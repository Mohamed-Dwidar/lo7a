<?php

namespace Modules\StudentModule\app\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// A delivery address of a student. Only one is_default per student (StudentAddressService).
class StudentAddress extends Model
{
    // student_id is set through $student->addresses()->create(), never from input
    protected $fillable = ['label', 'area', 'street', 'building', 'floor', 'apartment', 'landmark', 'lat', 'lng', 'is_default'];

    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
            'lat' => 'decimal:7',
            'lng' => 'decimal:7',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
