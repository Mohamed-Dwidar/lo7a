<?php

namespace Modules\OrderModule\app\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Modules\OrderModule\app\Http\Requests\Concerns\DeliveryTimeInput;

// admin: the delivery time (any: no lead time, no slots) and the recipient of an order
class OrderDeliveryRequest extends FormRequest
{
    use DeliveryTimeInput;

    public function authorize(): bool
    {
        return true;
    }

    // the mobile without spaces / dashes (as on the New order form)
    protected function prepareForValidation(): void
    {
        if (is_string($this->recipient_phone)) {
            $this->merge(['recipient_phone' => preg_replace('/[\s\-]/', '', $this->recipient_phone)]);
        }
    }

    public function rules(): array
    {
        return [
            'delivery_date' => ['required', 'date_format:Y-m-d'],
            'delivery_time' => ['required', 'date_format:H:i'],
            'recipient_name' => ['required', 'string', 'max:255'],
            'recipient_phone' => ['required', 'regex:/^01[0125]\d{8}$/'],
        ];
    }

    public function messages(): array
    {
        return ['recipient_phone.regex' => __('messages.orders.errors.phone')];
    }

    public function attributes(): array
    {
        return $this->deliveryAttributes() + [
            'recipient_name' => __('messages.orders.attributes.recipient_name'),
            'recipient_phone' => __('messages.orders.attributes.recipient_phone'),
        ];
    }
}
