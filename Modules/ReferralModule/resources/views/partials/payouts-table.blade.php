{{-- A student's payouts. @include(..., ['payouts' => $payouts, 'admin' => true]) (admin: notes + who paid) --}}
@if ($payouts->isEmpty())
    <p class="text-muted mb-0">{{ __('messages.referrals.payouts_empty') }}</p>
@else
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>{{ __('messages.referrals.attributes.date') }}</th>
                    <th>{{ __('messages.referrals.payout_attributes.amount') }}</th>
                    <th>{{ __('messages.referrals.payout_attributes.method') }}</th>
                    <th>{{ __('messages.referrals.payout_attributes.reference') }}</th>
                    @if (!empty($admin))
                        <th>{{ __('messages.referrals.payout_attributes.notes') }}</th>
                        <th>{{ __('messages.referrals.attributes.paid_by') }}</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @foreach ($payouts as $payout)
                    <tr>
                        <td>{{ $payout->paid_at?->format('Y-m-d') }}</td>
                        <td class="fw-semibold">{{ Str::money($payout->amount) }}</td>
                        <td>{{ __('messages.referrals.methods.' . $payout->method) }}</td>
                        <td dir="auto">{{ $payout->reference ?: '—' }}</td>
                        @if (!empty($admin))
                            <td class="text-wrap">{{ $payout->notes ?: '—' }}</td>
                            <td>{{ $payout->paidBy?->displayName() ?? '—' }}</td>
                        @endif
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
