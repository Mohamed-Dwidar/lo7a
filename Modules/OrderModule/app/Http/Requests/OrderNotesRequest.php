<?php

namespace Modules\OrderModule\app\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

// admin: the internal notes of an order
class OrderNotesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['admin_notes' => ['nullable', 'string', 'max:5000']];
    }

    public function attributes(): array
    {
        return ['admin_notes' => __('messages.orders.admin.attributes.admin_notes')];
    }
}
