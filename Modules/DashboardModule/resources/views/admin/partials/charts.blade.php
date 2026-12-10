{{--
    Orders per day and collected per day: two charts (a count and an amount never share an axis), drawn by dashboard.js with the
    local Chart.js; the same numbers in a table under them. $days = OrderStatsService::perDay()
--}}
@php($rows = collect($days)->map(fn ($day, $date) => [
    'label' => \Carbon\Carbon::parse($date)->translatedFormat('j M'),
    'date' => Str::date(\Carbon\Carbon::parse($date)),
    'orders' => $day['orders'],
    'orders_text' => trans_choice('dashboard.orders_count', $day['orders'], ['count' => $day['orders']]),
    'collected' => $day['collected'],
    'collected_text' => Str::money($day['collected']),
])->values())
<section class="card">
    <div class="dash-charts">
        @foreach (['orders', 'collected'] as $series)
            <figure class="dash-chart">
                <figcaption class="order-section__title">{{ __('dashboard.charts.' . $series) }}</figcaption>
                <div class="dash-chart__box"><canvas data-dashboard-chart="{{ $series }}" role="img" aria-label="{{ __('dashboard.charts.' . $series) }}"></canvas></div>
            </figure>
        @endforeach
    </div>
    <details class="dash-table">
        <summary>{{ __('dashboard.charts.table') }}</summary>
        <div class="table-responsive">
            <table class="table table-sm mb-0">
                <thead><tr><th>{{ __('dashboard.charts.day') }}</th><th class="text-end">{{ __('dashboard.cards.placed') }}</th><th class="text-end">{{ __('dashboard.cards.collected') }}</th></tr></thead>
                <tbody>
                    @foreach ($rows as $row)
                        <tr><td>{{ $row['date'] }}</td><td class="text-end">{{ $row['orders'] }}</td><td class="text-end">{{ $row['collected_text'] }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </details>
</section>
<script type="application/json" id="dashboard-days">@json($rows)</script>

@push('scripts')
    <script src="{{ asset('assets/vendor/chartjs/chart.umd.min.js') }}"></script>
@endpush
