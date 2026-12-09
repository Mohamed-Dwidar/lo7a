{{-- The students a referrer brought (ReferralService::referredStudents(): first name only). @include(..., ['referred' => $referred]) --}}
@if ($referred->isEmpty())
    <p class="text-muted mb-0">{{ __('messages.referrals.referred_empty') }}</p>
@else
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>{{ __('messages.referrals.attributes.first_name') }}</th>
                    <th>{{ __('messages.referrals.attributes.registered_at') }}</th>
                    <th>{{ __('messages.referrals.attributes.status') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($referred as $referee)
                    <tr>
                        <td>{{ $referee['first_name'] }}</td>
                        <td>{{ $referee['registered_at']?->format('Y-m-d') }}</td>
                        <td>@include('referralmodule::partials.referee-status', ['status' => $referee['status']])</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
