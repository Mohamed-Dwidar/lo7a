<?php

namespace Modules\ZoneModule\app\Http\Requests;

use App\Http\Requests\ReorderRequest;

class ZoneReorderRequest extends ReorderRequest
{
    protected string $table = 'zones';
}
