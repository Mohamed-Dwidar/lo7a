<?php

namespace Modules\OrderModule\app\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Modules\OrderModule\app\Http\Requests\Concerns\DeliveryTimeInput;
use Modules\OrderModule\app\Models\OrderStatus;

// admin: the new status + a note; the date / time only matter for not collected -> out for delivery (checked by OrderAdminService)
class OrderStatusRequest extends FormRequest
{
    use DeliveryTimeInput;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status' => ['required', 'in:' . implode(',', OrderStatus::KEYS)],
            'note' => ['nullable', 'string', 'max:1000'],
            'delivery_date' => ['nullable', 'required_with:delivery_time', 'date_format:Y-m-d'],
            'delivery_time' => ['nullable', 'required_with:delivery_date', 'date_format:H:i'],
        ];
    }

    public function attributes(): array
    {
        return $this->deliveryAttributes() + [
            'status' => __('messages.orders.attributes.status'),
            'note' => __('messages.orders.admin.attributes.note'),
        ];
    }
}
