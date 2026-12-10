{{--
    One alert switch of the logged in admin: 'alert' => 'sound' | 'desktop', 'icon' => 'ph-...', 'place' => 'menu' | 'page' (for the ids).
    The switch = what the admin wants (admins.alert_*), saved on click by order-alerts.js, which also keeps every copy of it on the
    page the same. [data-alert-state] = what this browser does with it: On, Off, Blocked by browser, Needs HTTPS ...
--}}
@php($isOn = Auth::user()->userable->{'alert_' . $alert})
<div class="alert-switch">
    <i class="ph-duotone {{ $icon }}" aria-hidden="true"></i>
    <label class="alert-switch__text" for="alert-{{ $alert }}-{{ $place }}">
        <span>{{ __('orders.alerts.' . $alert) }}</span>
        <small data-alert-state="{{ $alert }}">{{ __('js.new_order.state.' . ($isOn ? 'on' : 'off')) }}</small>
    </label>
    <div class="form-check form-switch mb-0">
        <input type="checkbox" role="switch" class="{{ config('layoutmodule.form.switch') }}" id="alert-{{ $alert }}-{{ $place }}"
            data-alert-switch="{{ $alert }}" autocomplete="off" @checked($isOn)>
    </div>
</div>
