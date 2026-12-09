{{--
    The fields of a settings page, one section per group: @include('settingmodule::admin.settings.partials.groups', ['groups' => ..., 'values' => [key => value]])
    $groups = SettingService::groups($page). Labels / hints: messages.settings.groups.* / keys.* / hints.*. Used by the site and the referral settings pages.
    Each field box is its definition's 'col' (col-12 by default; pairs col-md-6, triples col-md-4).
--}}
@foreach ($groups as $group => $definitions)
    <section class="settings-group">
        <h2 class="settings-group__title">{{ __('messages.settings.groups.' . $group) }}</h2>
        <div class="row">
            @foreach ($definitions as $key => $definition)
                @if ($definition['type'] === 'boolean')
                    @include('layoutmodule::partials.checkbox', ['name' => $key, 'label' => __('messages.settings.keys.' . $key), 'checked' => (bool) $values[$key],
                        'hint' => __('messages.settings.hints.' . $key), 'wrapperClass' => $definition['col'] ?? 'col-12'])
                @elseif (!empty($definition['options']))
                    @include('layoutmodule::partials.field', [
                        'name' => $key, 'type' => 'select', 'label' => __('messages.settings.keys.' . $key), 'value' => $values[$key],
                        'options' => collect($definition['options'])->mapWithKeys(fn ($option) => [$option => __('messages.settings.options.' . $option)])->all(),
                        'required' => true, 'hint' => __('messages.settings.hints.' . $key), 'wrapperClass' => $definition['col'] ?? 'col-12', 'addon' => null, 'money' => false, 'narrow' => true,
                        'wrapperAttrs' => !empty($definition['show_if']) ? 'data-show-if="' . e($definition['show_if']) . '"' : '',
                    ])
                @else
                    @php
                        // the addon: the currency (money), a unit, or % / EGP following a percent | fixed select (unit_from)
                        $addon = !empty($definition['unit_from'])
                            ? ['%' => 'data-show-if="' . e($definition['unit_from']) . '=percent"', __('messages.ui.currency') => 'data-show-if="' . e($definition['unit_from']) . '=fixed"']
                            : (!empty($definition['unit']) ? __('messages.ui.units.' . $definition['unit']) : null);
                    @endphp
                    @include('layoutmodule::partials.field', [
                        'name' => $key,
                        'type' => $definition['type'] === 'number' ? 'number' : (str_ends_with($key, '_number') ? 'tel' : 'text'),
                        'label' => __('messages.settings.keys.' . $key),
                        'value' => $values[$key],
                        'required' => str_starts_with($definition['rules'], 'required'),
                        'hint' => __('messages.settings.hints.' . $key),
                        'wrapperClass' => $definition['col'] ?? 'col-12',
                        'wrapperAttrs' => !empty($definition['show_if']) ? 'data-show-if="' . e($definition['show_if']) . '"' : '',
                        'money' => !empty($definition['money']),
                        'addon' => $addon,
                        'attrs' => $definition['type'] === 'number' ? 'step=' . (str_contains($definition['rules'], 'integer') ? '1' : '0.01') . ' min=0 dir=ltr' : (str_ends_with($key, '_number') ? 'dir=ltr' : ''),
                    ])
                @endif
            @endforeach
        </div>
    </section>
@endforeach
