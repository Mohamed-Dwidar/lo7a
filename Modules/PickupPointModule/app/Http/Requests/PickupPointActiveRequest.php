<?php

namespace Modules\PickupPointModule\app\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

// the active switch of a list row (layoutmodule::partials.row-toggle)
class PickupPointActiveRequest extends FormRequest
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
