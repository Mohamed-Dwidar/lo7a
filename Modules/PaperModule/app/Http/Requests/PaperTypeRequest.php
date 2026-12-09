<?php

namespace Modules\PaperModule\app\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// create (POST) / update (PUT {id})
class PaperTypeRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255', Rule::unique('paper_types', 'name')->ignore($this->route('id'))->whereNull('deleted_at')],
            'is_active' => 'required|boolean',
        ];
    }

    public function attributes(): array
    {
        return __('messages.paper_types.attributes');
    }

    public function authorize(): bool
    {
        return true;
    }
}
