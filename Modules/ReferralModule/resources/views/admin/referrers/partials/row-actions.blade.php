@include('layoutmodule::partials.row-menu', [
    'links' => array_values(array_filter([
        ['label' => __('messages.referrals.details'), 'icon' => 'ti-eye', 'url' => route('admin.referrals.show', $student->id)],
        (float) $student->balance > 0 ? ['label' => __('messages.referrals.pay_out'), 'icon' => 'ti-cash', 'url' => route('admin.referrals.payout.create', $student->id), 'modal' => true] : null,
    ])),
])
