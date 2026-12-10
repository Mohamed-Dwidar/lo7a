<?php

namespace Modules\OrderModule\app\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

// admin: cancel an order; the reason goes to the order's log
class OrderCancelRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['reason' => ['required', 'string', 'max:1000']];
    }

    public function attributes(): array
    {
        return ['reason' => __('messages.orders.admin.attributes.reason')];
    }
}
