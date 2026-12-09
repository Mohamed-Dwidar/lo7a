{{--
    Radio buttons shown as cards (pick one): label + validation error like partials.field.
    @include('layoutmodule::partials.choice-cards', [
        'name' => 'pickup_point_id', 'label' => 'College', 'required' => true, 'value' => $student->pickup_point_id,
        'options' => [value => ['title' => 'Alex Engineering', 'subtitle' => 'Shatby', 'icon' => 'ti-building', 'aside' => '25.00 EGP' (optional, shown at the card's end)]],
        'columns' => 'col-12 col-sm-6' (each card, default), 'wrapperClass' => 'col-12' (default), 'empty' => 'text when there are no options',
    ])
--}}
@php($current = (string) old($name, $value ?? ''))
<div data-field="{{ $name }}" class="{{ $wrapperClass ?? 'col-12' }} mb-3">
    <div class="{{ config('layoutmodule.form.label') }}" id="label-{{ $name }}">
        {{ $label }}
        @if (!empty($required))
            <span class="text-danger">*</span>
        @endif
    </div>
    <div class="row g-2 choice-cards" role="radiogroup" aria-labelledby="label-{{ $name }}">
        @forelse ($options as $optionValue => $option)
            <div class="{{ $columns ?? 'col-12 col-sm-6' }}">
                <input type="radio" class="choice-card__input" name="{{ $name }}" id="choice-{{ $name }}-{{ $optionValue }}" value="{{ $optionValue }}"
                    @checked($current === (string) $optionValue) @required(!empty($required))>
                <label class="choice-card" for="choice-{{ $name }}-{{ $optionValue }}">
                    @if (!empty($option['icon']))
                        <i class="ti {{ $option['icon'] }} choice-card__icon"></i>
                    @endif
                    <span class="choice-card__text">
                        <span class="choice-card__title">{{ $option['title'] }}</span>
                        @if (!empty($option['subtitle']))
                            <span class="choice-card__subtitle">{{ $option['subtitle'] }}</span>
                        @endif
                    </span>
                    @if (isset($option['aside']) && $option['aside'] !== '')
                        <span class="choice-card__aside">{{ $option['aside'] }}</span>
                    @endif
                    <i class="ti ti-circle-check choice-card__check"></i>
                </label>
            </div>
        @empty
            <div class="col-12 text-muted">{{ $empty ?? '' }}</div>
        @endforelse
    </div>
    @if (!empty($hint))
        <div class="{{ config('layoutmodule.form.hint') }}">{{ $hint }}</div>
    @endif
    @error($name)
        <div class="{{ config('layoutmodule.form.error') }}">{{ $message }}</div>
    @enderror
</div>
