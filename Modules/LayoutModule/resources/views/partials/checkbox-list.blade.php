{{--
    Many checkboxes of one array field (e.g. a role's permissions), with "select all".
    @include('layoutmodule::partials.checkbox-list', ['name' => 'permissions', 'label' => '...', 'options' => [value => label], 'checked' => [values]])
--}}
@php($checked = array_map('strval', (array) old($name, $checked ?? [])))
<div data-field="{{ $name }}" class="{{ $wrapperClass ?? 'col-12' }} mb-3" data-checkbox-list>
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
        <label class="{{ config('layoutmodule.form.label') }} mb-0">{{ $label }}</label>
        <div class="form-check mb-0">
            <input type="checkbox" class="{{ config('layoutmodule.form.checkbox') }}" id="field-{{ $name }}-all" data-check-all>
            <label for="field-{{ $name }}-all" class="{{ config('layoutmodule.form.checkbox_label') }}">{{ __('messages.roles.select_all') }}</label>
        </div>
    </div>
    <div class="row g-2">
        @foreach ($options as $value => $optionLabel)
            <div class="col-sm-6 col-lg-4">
                <div class="form-check border rounded px-5 py-2 m-0">
                    <input type="checkbox" name="{{ $name }}[]" value="{{ $value }}" id="field-{{ $name }}-{{ $value }}"
                        class="{{ config('layoutmodule.form.checkbox') }}" @checked(in_array((string) $value, $checked, true))>
                    <label for="field-{{ $name }}-{{ $value }}" class="{{ config('layoutmodule.form.checkbox_label') }}">{{ $optionLabel }}</label>
                </div>
            </div>
        @endforeach
    </div>
    @error($name)
        <div class="{{ config('layoutmodule.form.error') }}">{{ $message }}</div>
    @enderror
</div>
