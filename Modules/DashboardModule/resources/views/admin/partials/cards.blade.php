{{--
    A row of number cards: ['cards' => [...], see DashboardService::data(), 'group' => 'operations' | 'money' (optional: the row's name)]
    The whole card is the link (.stretched-link); the info button (dashboard.hints.<key>, when there is one) stays above it.
--}}
<div class="dash-cards" style="--cards: {{ count($cards) }}" @isset($group) role="group" aria-label="{{ __('dashboard.groups.' . $group) }}" @endisset>
    @foreach ($cards as $card)
        @php($hint = 'dashboard.hints.' . $card['key'])
        <div @class(['dash-card', 'dash-card--link' => $card['url'], 'dash-card--danger' => $card['danger'] ?? false])>
            <div class="dash-card__label">
                <i class="ph-duotone {{ $card['icon'] }}" aria-hidden="true"></i>
                @if ($card['url'])
                    <a href="{{ $card['url'] }}" class="stretched-link">{{ __('dashboard.cards.' . $card['key']) }}</a>
                @else
                    <span>{{ __('dashboard.cards.' . $card['key']) }}</span>
                @endif
                @if (Lang::has($hint))
                    <button type="button" class="dash-card__info" data-bs-toggle="tooltip" data-bs-title="{{ __($hint) }}" aria-label="{{ __($hint) }}"><i class="ti ti-info-circle" aria-hidden="true"></i></button>
                @endif
            </div>
            <strong class="dash-card__value">{{ $card['value'] }}</strong>
        </div>
    @endforeach
</div>
