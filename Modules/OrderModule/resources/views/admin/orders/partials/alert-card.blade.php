{{-- "Order alerts" card of My account (admins with can:orders); order-alerts.js fills the states --}}
<section class="card">
    <div class="order-section__head"><h5 class="order-section__title">{{ __('orders.alerts.title') }}</h5></div>
    <div class="card-body alert-settings">
        <div class="alert-settings__item">
            @include('ordermodule::admin.orders.partials.alert-switch', ['alert' => 'sound', 'icon' => 'ph-speaker-high', 'place' => 'page'])
            <button type="button" class="btn btn-light-secondary" data-alert-test><i class="ti ti-player-play"></i> {{ __('orders.alerts.test') }}</button>
        </div>
        <div class="alert-settings__item">
            @include('ordermodule::admin.orders.partials.alert-switch', ['alert' => 'desktop', 'icon' => 'ph-bell-ringing', 'place' => 'page'])
            <p class="alert-settings__permission" data-alert-permission role="status"></p>
            <button type="button" class="btn btn-primary" data-alert-allow hidden>{{ __('orders.alerts.allow') }}</button>
        </div>
    </div>
</section>
