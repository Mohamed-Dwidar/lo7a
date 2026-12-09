<?php

namespace Modules\OrderModule\app\Http\Requests;

use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Modules\OrderModule\app\Http\Requests\Concerns\OrderFormRules;

/**
 * Placing an order. The shape is checked here; prices, availability, ownership of the uploads, the lead time and the
 * coupon are checked again by OrderService::place() (inside its transaction).
 */
class OrderRequest extends FormRequest
{
    use OrderFormRules;

    public function authorize(): bool
    {
        return true;
    }

    // the recipient's mobile without spaces / dashes (same format as the student's mobile number)
    protected function prepareForValidation(): void
    {
        if (is_string($this->recipient_phone)) {
            $this->merge(['recipient_phone' => preg_replace('/[\s\-]/', '', $this->recipient_phone)]);
        }
    }

    public function rules(): array
    {
        return $this->pricingRules(true) + [
            'pickup_point_id' => ['nullable', 'required_if:destination_type,pickup_point', 'integer'],
            'address.zone_id' => ['nullable', 'required_if:destination_type,address', 'integer'],
            'address.street' => ['nullable', 'required_if:destination_type,address', 'string', 'max:255'],
            'address.building' => ['nullable', 'string', 'max:100'],
            'address.floor' => ['nullable', 'string', 'max:50'],
            'address.apartment' => ['nullable', 'string', 'max:50'],
            'address.landmark' => ['nullable', 'string', 'max:255'],
            'address.label' => ['nullable', 'string', 'max:100'],
            'delivery_date' => ['required', 'date_format:Y-m-d'],
            'delivery_time' => ['required', 'date_format:H:i'],
            'recipient_name' => ['required', 'string', 'max:255'],
            'recipient_phone' => ['required', 'regex:/^01[0125]\d{8}$/'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'payment_method' => ['required', 'in:cash,instapay,wallet'],
        ];
    }

    public function messages(): array
    {
        return ['recipient_phone.regex' => __('messages.orders.errors.phone')];
    }

    // validated() + delivery_at (the date and time as one Carbon, app timezone)
    public function orderData(): array
    {
        $data = $this->validated();
        $data['delivery_at'] = Carbon::createFromFormat('Y-m-d H:i', $data['delivery_date'] . ' ' . $data['delivery_time'])->second(0);

        return $data;
    }
}
