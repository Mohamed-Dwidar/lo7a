{{--
    Form field (template style) with label + hint + validation error.
    @include('layoutmodule::partials.field', [
        'name' => 'name', 'label' => 'Name',
        'type' => 'text|email|password|tel|number|date|textarea|select|file',  (default text)
        'value' => $model->name ?? null, 'required' => true,
        'options' => [value => label] or [value => ['name' => label, 'data' => ['amount' => 10]]] (select),
        'placeholder' => '- Select -' (select: an empty first option), 'hint' => '...', 'attrs' => 'dir=ltr autofocus',
        'size' => 'lg' (login / register pages), 'wrapperClass' => 'col-md-6' (the field box, default col-12),
    ])
--}}
@php
    $type = $type ?? 'text';
    $id = 'field-' . $name;
    $current = $type == 'password' || $type == 'file' ? null : old($name, $value ?? null);

    $classKey = in_array($type, ['textarea', 'select']) ? $type : (($size ?? null) == 'lg' ? 'input_lg' : 'input');
    $class = config('layoutmodule.form.' . $classKey);
    if ($errors->has($name)) {
        $class .= ' ' . config('layoutmodule.form.invalid');
    }
@endphp
<div data-field="{{ $name }}" class="{{ $wrapperClass ?? 'col-12' }} mb-3">
    <label for="{{ $id }}" class="{{ config('layoutmodule.form.label') }}">
        {{ $label }}
        @if (!empty($required))
            <span class="text-danger">*</span>
        @endif
    </label>

    @if ($type == 'textarea')
        <textarea name="{{ $name }}" id="{{ $id }}" rows="4" class="{{ $class }}" @required(!empty($required)) {!! $attrs ?? '' !!}>{{ $current }}</textarea>
    @elseif ($type == 'select')
        <select name="{{ $name }}" id="{{ $id }}" class="{{ $class }}" @required(!empty($required)) {!! $attrs ?? '' !!}>
            @isset($placeholder)
                <option value="">{{ $placeholder }}</option>
            @endisset
            @foreach ($options as $optionValue => $optionLabel)
                {{-- an option can be ['name' => ..., 'data' => ['amount' => 10]] (data-amount="10") --}}
                <option value="{{ $optionValue }}" @selected((string) $current === (string) $optionValue)
                    @if (is_array($optionLabel)) @foreach ($optionLabel['data'] ?? [] as $dataKey => $dataValue) data-{{ $dataKey }}="{{ $dataValue }}" @endforeach @endif
                    >{{ Str::humanize(is_array($optionLabel) ? $optionLabel['name'] : $optionLabel) }}</option>
            @endforeach
        </select>
    @else
        <input type="{{ $type }}" name="{{ $name }}" id="{{ $id }}" class="{{ $class }}"
            @if ($current !== null) value="{{ $current }}" @endif
            @if ($type == 'file') accept="image/*" @endif
            @required(!empty($required))
            {!! $attrs ?? '' !!}>
    @endif

    @if (!empty($hint))
        <div class="{{ config('layoutmodule.form.hint') }}">{{ $hint }}</div>
    @endif
    @error($name)
        <div class="{{ config('layoutmodule.form.error') }}">{{ $message }}</div>
    @enderror
</div>
