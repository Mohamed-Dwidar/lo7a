{{--
    On / off switch in a list row, saved by ajax as soon as it is clicked (custom.js [data-toggle-form]):
    the switch is locked until the answer, then the row is updated (or switched back on error).
    @include('layoutmodule::partials.row-toggle', [
        'url' => route('...active', $model->id), 'row' => $model->id,
        'name' => 'is_active', 'checked' => $model->is_active,
        'on' => 1, 'off' => 0, (values sent, default 1 / 0)    'method' => 'PATCH' (default),
        'onLabel' => 'نشط', 'offLabel' => 'غير نشط', 'title' => '...',
    ])
--}}
<form method="POST" action="{{ $url }}" data-ajax data-toggle-form data-row="{{ $row }}" class="row-toggle">
    @csrf
    @method($method ?? 'PATCH')
    <input type="hidden" name="{{ $name }}" value="{{ $off ?? 0 }}">
    <div class="form-check form-switch mb-0" title="{{ $title ?? ($checked ? __('layoutmodule::ui.toggle.deactivate') : __('layoutmodule::ui.toggle.activate')) }}">
        <input type="checkbox" name="{{ $name }}" value="{{ $on ?? 1 }}" class="{{ config('layoutmodule.form.switch') }}" id="toggle-{{ $name }}-{{ $row }}" @checked($checked)>
        <label class="form-check-label" for="toggle-{{ $name }}-{{ $row }}">{{ $checked ? $onLabel ?? __('layoutmodule::ui.toggle.on') : $offLabel ?? __('layoutmodule::ui.toggle.off') }}</label>
        <span class="spinner-border spinner-border-sm row-toggle__spinner" aria-hidden="true"></span>
    </div>
</form>
