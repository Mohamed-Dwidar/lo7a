<?php

namespace Modules\PaperModule\app\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// create (POST) / update (PUT {id})
class PaperSizeRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:50', Rule::unique('paper_sizes', 'name')->ignore($this->route('id'))->whereNull('deleted_at')],
            'width_mm' => 'nullable|integer|min:1|max:10000',
            'height_mm' => 'nullable|integer|min:1|max:10000',
            'is_active' => 'required|boolean',
        ];
    }

    public function attributes(): array
    {
        return __('messages.paper_sizes.attributes');
    }

    public function authorize(): bool
    {
        return true;
    }
}
