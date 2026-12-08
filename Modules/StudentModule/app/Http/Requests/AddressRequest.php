<?php

namespace Modules\StudentModule\app\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

// account.address.update: the default address (student_id / is_default are never read from the request)
class AddressRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'label' => 'nullable|string|max:100',
            'area' => 'required|string|max:255',
            'street' => 'required|string|max:255',
            'building' => 'nullable|string|max:100',
            'floor' => 'nullable|string|max:50',
            'apartment' => 'nullable|string|max:50',
            'landmark' => 'nullable|string|max:255',
            'lat' => 'nullable|numeric|between:-90,90|required_with:lng',
            'lng' => 'nullable|numeric|between:-180,180|required_with:lat',
        ];
    }

    public function attributes(): array
    {
        return __('messages.account.address_attributes');
    }

    public function authorize(): bool
    {
        return true;
    }
}
