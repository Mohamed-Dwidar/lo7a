<form method="POST" action="{{ route('admin.extras.destroy', $extra->id) }}" class="{{ !empty($menu) ? '' : 'd-inline' }}" data-ajax data-row="{{ $extra->id }}"
    data-confirm="{{ __('messages.extras.confirm_delete', ['name' => $extra->name]) }}"
    data-confirm-title="{{ __('messages.extras.confirm_delete_title') }}"
    data-confirm-button="{{ __('messages.ui.delete') }}"
    data-confirm-variant="danger">
    @csrf
    @method('DELETE')
    <button type="submit" class="{{ !empty($menu) ? config('layoutmodule.menu.item') . ' text-danger' : 'btn btn-danger' }}">
        <i class="ti ti-trash {{ config('layoutmodule.menu.icon') }}"></i> {{ __('messages.ui.delete') }}
    </button>
</form>
