<?php

namespace Modules\ZoneModule\app\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// create (POST) / update (PUT {id}). No delivery_fee: it comes from the settings only.
class ZoneRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255', Rule::unique('zones', 'name')->ignore($this->route('id'))->whereNull('deleted_at')],
            'is_active' => 'required|boolean',
        ];
    }

    public function attributes(): array
    {
        return __('messages.zones.attributes');
    }

    public function authorize(): bool
    {
        return true;
    }
}
