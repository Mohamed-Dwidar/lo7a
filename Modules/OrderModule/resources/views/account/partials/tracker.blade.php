{{--
    The student's tracker: the statuses with a student_step (files received, printing, out for delivery, delivered), in the
    current status color: done steps (check) and the current step (its icon, highlighted ring, bold label) in that color,
    future steps grey. A status without a step (not collected, cancelled) shows its own colored message instead, with a
    WhatsApp button inside (message "Order <code> — not collected / cancelled") when a number is set.
    @include('ordermodule::account.partials.tracker', ['order' => $order, 'steps' => $trackerSteps, 'whatsapp' => '2010…' or ''])
--}}
@php
    $status = $order->orderStatus;
    $current = $status->student_step;
@endphp
@if ($current === null)
    <div class="order-state-message" style="--status-color: {{ $status->cssColor() }}" role="status">
        <i class="ti ti-{{ $status->icon ?: 'info-circle' }}" aria-hidden="true"></i>
        <span class="order-state-message__text">{{ __('messages.orders.status_messages.' . $status->key) }}</span>
        @if (!empty($whatsapp))
            <a href="https://wa.me/{{ $whatsapp }}?text={{ rawurlencode(__('messages.orders.whatsapp_status_text.' . $status->key, ['code' => $order->code])) }}"
                target="_blank" rel="noopener" class="btn btn-whatsapp btn-sm order-state-message__action"><i class="ti ti-brand-whatsapp" aria-hidden="true"></i> {{ __('messages.orders.contact_us') }}</a>
        @endif
    </div>
@else
    <ol class="order-tracker" style="--status-color: {{ $status->cssColor() }}" aria-label="{{ __('messages.orders.attributes.status') }}">
        @foreach ($steps as $step)
            @php
                $done = $step->student_step < $current;
                $isCurrent = $step->student_step === $current;
            @endphp
            <li @class(['order-tracker__step', 'is-done' => $done, 'is-current' => $isCurrent]) @if ($isCurrent) aria-current="step" @endif>
                <span class="order-tracker__dot">
                    @if ($done)
                        <i class="ti ti-check" aria-hidden="true"></i>
                    @elseif ($isCurrent && $step->icon)
                        <i class="ti ti-{{ $step->icon }}" aria-hidden="true"></i>
                    @else
                        {{ $step->student_step }}
                    @endif
                </span>
                <span class="order-tracker__label">{{ $step->label() }}</span>
            </li>
        @endforeach
    </ol>
@endif
