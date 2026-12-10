<?php

namespace Modules\OrderModule\app\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

// admin: the checked page count of a file
class OrderPagesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['pages' => ['required', 'integer', 'min:1', 'max:' . (int) config('ordermodule.pdf.max_pages', 2000)]];
    }

    public function attributes(): array
    {
        return ['pages' => __('messages.orders.attributes.pages')];
    }
}
