<?php

namespace Modules\ExtraModule\app\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\ExtraModule\app\Models\Extra;
use Modules\ExtraModule\app\Services\ExtraService;

// create (POST, super-admin) / update (PUT {id}). An admin with `pricing` only: price + is_active, nothing else is validated or kept.
class ExtraRequest extends FormRequest
{
    public function rules(): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:255', Rule::unique('extras', 'name')->ignore($this->route('id'))->whereNull('deleted_at')],
            'applies_to' => ['required', Rule::in(Extra::APPLIES_TO)],
            'delivery_fee' => 'required|numeric|min:0|max:99999999.99',
            'price' => 'required|numeric|min:0|max:99999999.99',
            'is_active' => 'required|boolean',
        ];

        return array_intersect_key($rules, array_flip(app(ExtraService::class)->editableFields($this->user())));
    }

    public function attributes(): array
    {
        return __('messages.extras.attributes');
    }

    public function authorize(): bool
    {
        return true;
    }
}
