{{--
    Save + Cancel of the create / edit forms. In the popup Cancel closes it, on a full page it goes to $cancel.
    @include('layoutmodule::partials.form-actions', ['cancel' => route('...index')])
--}}
<div class="form-actions d-flex gap-2 mt-2">
    <button type="submit" class="btn btn-primary"><i class="ti ti-device-floppy"></i> {{ __('layoutmodule::ui.save') }}</button>
    @if (request()->ajax())
        <button type="button" data-bs-dismiss="modal" class="btn btn-light-secondary">{{ __('layoutmodule::ui.cancel') }}</button>
    @else
        <a href="{{ $cancel }}" class="btn btn-light-secondary">{{ __('layoutmodule::ui.cancel') }}</a>
    @endif
</div>
