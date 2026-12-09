<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

// the active switch of an admin list row (layoutmodule::partials.row-toggle)
class RowActiveRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'is_active' => 'required|boolean',
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
