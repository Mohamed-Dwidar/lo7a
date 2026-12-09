<?php

namespace Modules\ExtraModule\app\Http\Requests;

use App\Http\Requests\ReorderRequest;

class ExtraReorderRequest extends ReorderRequest
{
    protected string $table = 'extras';
}
