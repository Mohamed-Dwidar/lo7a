<?php

namespace Modules\OrderModule\app\Http\Requests\Concerns;

// the field names / labels shared by the quote and place requests of the New order screen
trait OrderFormRules
{
    // the specs of the files and the order extras ($required: placing the order)
    protected function pricingRules(bool $required): array
    {
        $need = $required ? 'required' : 'nullable';

        return [
            'files' => [$need, 'array', 'max:' . (int) config('ordermodule.max_files', 30)],
            'files.*.uuid' => ['required', 'uuid'],
            'files.*.paper_type_id' => [$need, 'integer'],
            'files.*.paper_size_id' => [$need, 'integer'],
            'files.*.color_mode' => [$need, 'in:bw,color'],
            'files.*.copies' => [$need, 'integer', 'min:1', 'max:500'],
            'files.*.extras' => ['nullable', 'array'],
            'files.*.extras.*' => ['integer'],
            'order_extras' => ['nullable', 'array'],
            'order_extras.*' => ['integer'],
            'destination_type' => [$need, 'in:pickup_point,address'],
            'pickup_point_id' => ['nullable', 'integer'],
            'address' => ['nullable', 'array'],
            'address.zone_id' => ['nullable', 'integer'],
            'coupon_code' => ['nullable', 'string', 'max:30'],
        ];
    }

    public function attributes(): array
    {
        return [
            'files' => __('messages.orders.attributes.files'),
            'files.*.paper_type_id' => __('messages.orders.attributes.paper_type'),
            'files.*.paper_size_id' => __('messages.orders.attributes.paper_size'),
            'files.*.color_mode' => __('messages.orders.attributes.color_mode'),
            'files.*.copies' => __('messages.orders.attributes.copies'),
            'destination_type' => __('messages.orders.attributes.destination'),
            'pickup_point_id' => __('messages.orders.attributes.pickup_point'),
            'address.zone_id' => __('messages.account.address_attributes.zone_id'),
            'address.street' => __('messages.account.address_attributes.street'),
            'address.building' => __('messages.account.address_attributes.building'),
            'address.floor' => __('messages.account.address_attributes.floor'),
            'address.apartment' => __('messages.account.address_attributes.apartment'),
            'address.landmark' => __('messages.account.address_attributes.landmark'),
            'address.label' => __('messages.account.address_attributes.label'),
            'delivery_date' => __('messages.orders.attributes.delivery_date'),
            'delivery_time' => __('messages.orders.attributes.delivery_time'),
            'recipient_name' => __('messages.orders.attributes.recipient_name'),
            'recipient_phone' => __('messages.orders.attributes.recipient_phone'),
            'notes' => __('messages.orders.attributes.notes'),
            'payment_method' => __('messages.orders.attributes.payment_method'),
            'coupon_code' => __('messages.orders.attributes.coupon'),
        ];
    }
}
