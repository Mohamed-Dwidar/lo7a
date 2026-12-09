<?php

namespace Modules\PickupPointModule\app\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

// create (POST) / update (PUT {id})
class PickupPointRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'address' => 'required|string|max:255',
            'notes' => 'nullable|string|max:2000',
            'lat' => 'nullable|numeric|between:-90,90|required_with:lng',
            'lng' => 'nullable|numeric|between:-180,180|required_with:lat',
            'delivery_fee' => 'required|numeric|min:0|max:99999999.99',
            'is_active' => 'required|boolean',
        ];
    }

    public function attributes(): array
    {
        return __('messages.pickup_points.attributes');
    }

    public function authorize(): bool
    {
        return true;
    }
}
