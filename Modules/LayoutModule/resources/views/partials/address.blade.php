{{--
    A delivery address as it is written: label (optional), street + building / floor / apartment, then the zone, then the
    landmark (muted). One order everywhere: student profile, student order page, admin order page.
    $address: anything with street, building, floor, apartment, landmark (StudentAddress, Order); $zone: the zone's name;
    $label: shown as a tag; $class: extra class ('st-address' = the bigger block of the student profile).
    @include('layoutmodule::partials.address', ['address' => $order, 'zone' => $order->zone_name])
--}}
@php
    $addressLine = collect([
        $address->street,
        filled($address->building) ? __('messages.account.address_line.building', ['value' => $address->building]) : null,
        filled($address->floor) ? __('messages.account.address_line.floor', ['value' => $address->floor]) : null,
        filled($address->apartment) ? __('messages.account.address_line.apartment', ['value' => $address->apartment]) : null,
    ])->filter()->implode(__('messages.account.address_line.separator'));
@endphp
<address class="address-block {{ $class ?? '' }}">
    @if (filled($label ?? null))
        <span class="address-block__label">{{ $label }}</span>
    @endif
    <div class="address-block__line">{{ $addressLine }}</div>
    @if (filled($zone ?? null))
        <div class="address-block__zone">{{ $zone }}</div>
    @endif
    @if (filled($address->landmark))
        <div class="address-block__landmark"><i class="ti ti-flag" aria-hidden="true"></i> {{ $address->landmark }}</div>
    @endif
</address>
