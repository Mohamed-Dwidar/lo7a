<?php

namespace Modules\OrderModule\app\Http\Requests\Concerns;

use Carbon\Carbon;

// the Date + Time inputs of the admin order forms
trait DeliveryTimeInput
{
    // the two inputs as one Carbon (app timezone), null when they are empty
    public function deliveryAt(): ?Carbon
    {
        $data = $this->validated();

        return empty($data['delivery_date']) || empty($data['delivery_time']) ? null
            : Carbon::createFromFormat('Y-m-d H:i', $data['delivery_date'] . ' ' . $data['delivery_time'])->second(0);
    }

    protected function deliveryAttributes(): array
    {
        return [
            'delivery_date' => __('messages.orders.attributes.delivery_date'),
            'delivery_time' => __('messages.orders.attributes.delivery_time'),
        ];
    }
}
