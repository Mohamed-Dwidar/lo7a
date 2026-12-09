<?php

namespace Modules\StudentModule\app\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\ZoneModule\app\Models\Zone;

// A delivery address of a student. Only one is_default per student (StudentAddressService).
class StudentAddress extends Model
{
    // student_id is set through $student->addresses()->create(), never from input
    protected $fillable = ['label', 'zone_id', 'street', 'building', 'floor', 'apartment', 'landmark', 'lat', 'lng', 'is_default'];

    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
            'lat' => 'decimal:7',
            'lng' => 'decimal:7',
        ];
    }

    // a deleted zone is still shown on the address
    public function zone(): BelongsTo
    {
        return $this->belongsTo(Zone::class)->withTrashed();
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
