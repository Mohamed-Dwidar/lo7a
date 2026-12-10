{{-- New-order alerts on every admin page (admins with can:orders); data-alert-*: what this admin wants (My account) --}}
@php($alertAdmin = Auth::user()->userable)
<script src="{{ asset('assets/js/order-alerts.js') }}?v={{ filemtime(public_path('assets/js/order-alerts.js')) }}"
    data-poll="{{ route('admin.orders.poll') }}" data-orders="{{ route('admin.orders.index') }}"
    data-save="{{ route('admin.account.alerts') }}" data-alert-sound="{{ (int) $alertAdmin->alert_sound }}" data-alert-desktop="{{ (int) $alertAdmin->alert_desktop }}"
    data-sound="{{ asset('assets/sounds/new-order.wav') }}" data-icon="{{ asset('assets/images/favicon.png') }}"></script>
