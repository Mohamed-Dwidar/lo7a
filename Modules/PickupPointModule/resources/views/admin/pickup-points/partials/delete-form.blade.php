<form method="POST" action="{{ route('admin.pickup_points.destroy', $point->id) }}" class="{{ !empty($menu) ? '' : 'd-inline' }}" data-ajax data-row="{{ $point->id }}"
    data-confirm="{{ __('messages.pickup_points.confirm_delete', ['name' => $point->name]) }}"
    data-confirm-title="{{ __('messages.pickup_points.confirm_delete_title') }}"
    data-confirm-button="{{ __('messages.ui.delete') }}"
    data-confirm-variant="danger">
    @csrf
    @method('DELETE')
    <button type="submit" class="{{ !empty($menu) ? config('layoutmodule.menu.item') . ' text-danger' : 'btn btn-danger' }}">
        <i class="ti ti-trash {{ config('layoutmodule.menu.icon') }}"></i> {{ __('messages.ui.delete') }}
    </button>
</form>
