{{--
    One order in "My orders". @include('ordermodule::account.partials.order-card', ['order' => $order, 'whatsapp' => '2010…' or ''])
    (files loaded). "Track" (filled) while the order isn't finished (files received, printing, out for delivery); "View"
    (outline) once its status is final (delivered / not collected / cancelled). A not collected order gets a small outline
    WhatsApp "Contact us" button under its status badge, on the date's row (same height as the badge; that row always
    keeps the badge's height, so every card header has the same height and the bodies line up).
--}}
@php
    $boards = $order->boards();
    $status = $order->orderStatus;
@endphp
<article class="st-panel order-card">
    {{-- 2 rows: code | status badge; date | Contact us (not collected only) --}}
    <div class="order-card__head">
        <a href="{{ route('account.orders.show', $order->id) }}" class="order-card__code" dir="ltr">{{ $order->code }}</a>
        <div class="order-card__state">@include('ordermodule::partials.status-badge', ['status' => $status])</div>
        <div class="order-card__date">{{ Str::dateTime($order->created_at) }}</div>
        @if ($status?->hasKey(\Modules\OrderModule\app\Models\OrderStatus::NOT_COLLECTED) && !empty($whatsapp))
            <a href="https://wa.me/{{ $whatsapp }}?text={{ rawurlencode(__('messages.orders.whatsapp_text', ['code' => $order->code])) }}" target="_blank" rel="noopener"
                class="btn order-card__contact"><i class="ti ti-brand-whatsapp" aria-hidden="true"></i> {{ __('messages.orders.contact_us') }}</a>
        @endif
    </div>
    <div class="order-card__body">
        <dl class="order-card__facts">
            <div>
                <dt>{{ __('messages.orders.summary.files') }}</dt>
                <dd>{{ trans_choice('messages.orders.files_count', $order->files->count(), ['count' => $order->files->count()]) }} · {{ trans_choice('messages.orders.boards_count', $boards, ['count' => $boards]) }}</dd>
            </div>
            <div>
                <dt>{{ __('messages.orders.show.time') }}</dt>
                <dd>{{ Str::dateTime($order->delivery_at) }}</dd>
            </div>
            {{-- the destination can be long: its own full row, wrapping --}}
            <div class="order-card__wide">
                <dt>{{ __('messages.orders.attributes.destination') }}</dt>
                <dd>@include('ordermodule::account.partials.destination', ['order' => $order])</dd>
            </div>
        </dl>
    </div>
    <div class="order-card__foot">
        <div class="order-card__total">
            <span>{{ __('messages.orders.attributes.total') }}</span>
            <strong>{{ Str::money($order->total) }}</strong>
        </div>
        <a href="{{ route('account.orders.show', $order->id) }}" @class(['btn', 'btn-primary' => !$status?->is_final, 'btn-outline-dark' => (bool) $status?->is_final])>{{ $status?->is_final ? __('messages.orders.view') : __('messages.orders.track') }}</a>
    </div>
</article>
