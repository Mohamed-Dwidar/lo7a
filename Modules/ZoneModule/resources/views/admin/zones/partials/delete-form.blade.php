<form method="POST" action="{{ route('admin.zones.destroy', $zone->id) }}" class="{{ !empty($menu) ? '' : 'd-inline' }}" data-ajax data-row="{{ $zone->id }}"
    data-confirm="{{ __('messages.zones.confirm_delete', ['name' => $zone->name]) }}"
    data-confirm-title="{{ __('messages.zones.confirm_delete_title') }}"
    data-confirm-button="{{ __('messages.ui.delete') }}"
    data-confirm-variant="danger">
    @csrf
    @method('DELETE')
    <button type="submit" class="{{ !empty($menu) ? config('layoutmodule.menu.item') . ' text-danger' : 'btn btn-danger' }}">
        <i class="ti ti-trash {{ config('layoutmodule.menu.icon') }}"></i> {{ __('messages.ui.delete') }}
    </button>
</form>
