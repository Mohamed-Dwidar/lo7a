<?php

namespace Modules\PaperModule\app\Http\Requests;

use App\Http\Requests\ReorderRequest;

class PaperSizeReorderRequest extends ReorderRequest
{
    protected string $table = 'paper_sizes';
}
