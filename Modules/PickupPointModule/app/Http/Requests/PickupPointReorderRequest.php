<?php

namespace Modules\PickupPointModule\app\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

// drag and drop in the list: the ids of the dragged page, in their new order
class PickupPointReorderRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'ids' => 'required|array|min:2|max:500',
            'ids.*' => 'required|integer|distinct|exists:pickup_points,id',
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
