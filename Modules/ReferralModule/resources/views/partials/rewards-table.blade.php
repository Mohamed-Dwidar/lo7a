{{-- A referrer's rewards. @include(..., ['rewards' => $rewards, 'admin' => true]) (admin: the order id + the full referee name) --}}
@if ($rewards->isEmpty())
    <p class="text-muted mb-0">{{ __('referrals.rewards_empty') }}</p>
@else
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>{{ __('referrals.attributes.date') }}</th>
                    <th>{{ __('referrals.attributes.friend') }}</th>
                    @if (!empty($admin))
                        <th>{{ __('referrals.attributes.order') }}</th>
                    @endif
                    <th>{{ __('referrals.attributes.base_amount') }}</th>
                    <th>{{ __('referrals.attributes.rate') }}</th>
                    <th>{{ __('referrals.attributes.amount') }}</th>
                    <th>{{ __('referrals.attributes.status') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($rewards as $reward)
                    <tr>
                        <td>{{ Str::date($reward->created_at) }}</td>
                        <td>{{ !empty($admin) ? $reward->referee?->name : Str::before(trim((string) $reward->referee?->name), ' ') }}</td>
                        @if (!empty($admin))
                            <td>{{ $reward->order_id ? '#' . $reward->order_id : '—' }}</td>
                        @endif
                        <td>{{ Str::money($reward->base_amount) }}</td>
                        <td dir="ltr">{{ $reward->type === 'fixed' ? __('referrals.rate_fixed') : rtrim(rtrim(number_format((float) $reward->rate, 2), '0'), '.') . '%' }}</td>
                        <td class="fw-semibold">{{ Str::money($reward->amount) }}</td>
                        <td>@include('referralmodule::partials.reward-status', ['status' => $reward->status])</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
