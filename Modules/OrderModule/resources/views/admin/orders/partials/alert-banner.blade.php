{{--
    Top of every admin page (can:orders): an alert the admin wants still waits for this browser (sound blocked, notifications not
    allowed). order-alerts.js shows it; closed = hidden until the tab is closed.
--}}
<div class="alerts-banner" data-alerts-banner role="status" hidden>
    <i class="ph-duotone ph-bell-ringing" aria-hidden="true"></i>
    <span class="alerts-banner__text" data-alerts-banner-text>{{ __('orders.alerts.banner') }}</span>
    <button type="button" class="btn btn-sm btn-primary" data-alerts-enable>{{ __('orders.alerts.enable') }}</button>
    <button type="button" class="btn-close" data-alerts-dismiss aria-label="{{ __('js.new_order.close') }}"></button>
</div>
