@extends('layoutmodule::admin.main')

{{-- Site settings, one section per group (SettingService::groups(): hidden features are not in it). --}}
@section('title', __('messages.settings.title'))

@section('content')
    <form method="POST" action="{{ route('admin.settings.update') }}" data-ajax class="card-body">
        @csrf
        @method('PUT')

        @foreach ($groups as $group => $definitions)
            <section class="settings-group">
                <h2 class="settings-group__title">{{ __('messages.settings.groups.' . $group) }}</h2>
                <div class="row">
                    @foreach ($definitions as $key => $definition)
                        @if ($definition['type'] === 'boolean')
                            @include('layoutmodule::partials.checkbox', ['name' => $key, 'label' => __('messages.settings.keys.' . $key), 'checked' => (bool) $values[$key],
                                'hint' => __('messages.settings.hints.' . $key), 'wrapperClass' => 'col-md-6'])
                        @else
                            @include('layoutmodule::partials.field', [
                                'name' => $key,
                                'type' => $definition['type'] === 'number' ? 'number' : (str_ends_with($key, '_number') ? 'tel' : 'text'),
                                'label' => __('messages.settings.keys.' . $key),
                                'value' => $values[$key],
                                'required' => str_starts_with($definition['rules'], 'required'),
                                'hint' => __('messages.settings.hints.' . $key),
                                'wrapperClass' => 'col-md-6',
                                'attrs' => $definition['type'] === 'number' ? 'step=' . (str_contains($definition['rules'], 'integer') ? '1' : '0.01') . ' min=0 dir=ltr' : (str_ends_with($key, '_number') ? 'dir=ltr' : ''),
                            ])
                        @endif
                    @endforeach
                </div>
            </section>
        @endforeach

        <div class="form-actions d-flex flex-wrap gap-2 mt-2">
            <button type="submit" class="btn btn-primary"><i class="ti ti-device-floppy"></i> {{ __('messages.ui.save') }}</button>
        </div>
    </form>
@endsection
