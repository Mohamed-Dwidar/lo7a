@extends('layoutmodule::admin.main')

{{--
    Admin home (DashboardService::data()): the "Now" cards, then what follows ?period= (its cards, and charts except for today), then the lists.
    Each part comes only when the admin has its permission; without any of them: a welcome text.
--}}
@section('title', __('dashboard.title'))

@section('content')
    <div class="order-page dash">
        @if ($nowCards)
            <section class="card">
                <div class="order-section__head"><h5 class="order-section__title">{{ __('dashboard.now') }}</h5></div>
                @foreach ($nowCards as $group => $cards)
                    @include('dashboardmodule::admin.partials.cards', ['cards' => $cards, 'group' => $group])
                @endforeach
            </section>
        @endif

        @if ($periodCards)
            <section class="card">
                <nav class="status-tabs dash-periods" aria-label="{{ __('dashboard.period') }}">
                    @foreach ($periods as $name)
                        <a href="{{ route('admin.dashboard', ['period' => $name]) }}" @class(['status-tabs__tab', 'active' => $name === $period]) @if ($name === $period) aria-current="page" @endif>{{ __('dashboard.periods.' . $name) }}</a>
                    @endforeach
                </nav>
                @include('dashboardmodule::admin.partials.cards', ['cards' => $periodCards])
            </section>
        @endif

        @if ($days !== null)
            @include('dashboardmodule::admin.partials.charts')
        @endif

        @if ($lists)
            <div class="dash-grid">
                @foreach ($lists as $key => $list)
                    @include('dashboardmodule::admin.partials.orders', ['key' => $key] + $list)
                @endforeach
            </div>
        @endif

        @if (! $periodCards && ! $nowCards)
            <div class="card">
                <div class="card-body text-center py-5">
                    @include('layoutmodule::partials.logo', ['height' => 'min(90px, 15vw)', 'horizontal' => true, 'class' => 'mb-4'])
                    <h4>{{ __('dashboard.welcome') }}</h4>
                </div>
            </div>
        @endif
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('assets/js/dashboard.js') }}?v={{ filemtime(public_path('assets/js/dashboard.js')) }}"></script>
@endpush
