<?php

namespace Modules\PaperModule\app\Http\Requests;

use App\Http\Requests\ReorderRequest;

class PaperTypeReorderRequest extends ReorderRequest
{
    protected string $table = 'paper_types';
}
