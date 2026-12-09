<?php

namespace Modules\OrderModule\app\Models;

use Illuminate\Database\Eloquent\Model;

// A file uploaded on the New order screen (private disk). order_id null = not used by an order yet (deleted after 24h).
class OrderUpload extends Model
{
    const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'pages' => 'integer',
            'size_bytes' => 'integer',
            'pages_verified' => 'boolean',
        ];
    }

    public function isPdf(): bool
    {
        return $this->mime === 'application/pdf';
    }
}
