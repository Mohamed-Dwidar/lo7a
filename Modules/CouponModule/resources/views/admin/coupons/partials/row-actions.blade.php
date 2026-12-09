@include('layoutmodule::partials.row-menu', [
    'links' => [
        ['label' => __('messages.coupons.details'), 'icon' => 'ti-eye', 'url' => route('admin.coupons.show', $coupon->id)],
        ['label' => __('messages.ui.edit'), 'icon' => 'ti-pencil', 'url' => route('admin.coupons.edit', $coupon->id), 'modal' => true],
    ],
    'actions' => [['view' => 'couponmodule::admin.coupons.partials.delete-form', 'data' => ['coupon' => $coupon]]],
])
