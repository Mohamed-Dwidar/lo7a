{{--
    The order's log, newest first: status changes (badge from → badge to) and notes (payment, delivery, pages, files).
    @include('ordermodule::admin.orders.partials.log', ['logs' => $order->statusLogs])
--}}
<ol class="order-log">
    @foreach ($logs->sortByDesc('id') as $log)
        <li class="order-log__item" @unless ($log->isNote()) style="--status-color: {{ $log->toStatus->cssColor() }}" @endunless>
            @unless ($log->isNote())
                <div class="order-log__change">
                    @if ($log->fromStatus)
                        @include('ordermodule::partials.status-badge', ['status' => $log->fromStatus])
                        <i class="ti ti-arrow-right" aria-hidden="true"></i>
                    @else
                        <span class="fw-semibold">{{ __('messages.orders.admin.logs.placed') }}</span>
                    @endif
                    @include('ordermodule::partials.status-badge', ['status' => $log->toStatus])
                </div>
            @endunless
            @if ($log->note)
                <div class="order-log__note">{{ $log->note }}</div>
            @endif
            <div class="text-muted small">{{ collect([$log->user?->displayName(), Str::dateTime($log->created_at)])->filter()->implode(' · ') }}</div>
        </li>
    @endforeach
</ol>
