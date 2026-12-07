<form method="POST" action="{{ route('admin.admins.destroy', $admin->id) }}" class="{{ !empty($menu) ? '' : 'd-inline' }}" data-ajax data-row="{{ $admin->id }}"
    data-confirm="{{ __('adminmodule::admins.confirm_delete', ['name' => $admin->name]) }}"
    data-confirm-title="{{ __('adminmodule::admins.confirm_delete_title') }}"
    data-confirm-button="{{ __('layoutmodule::ui.delete') }}"
    data-confirm-variant="danger">
    @csrf
    @method('DELETE')
    <button type="submit" class="{{ !empty($menu) ? config('layoutmodule.menu.item') . ' text-danger' : 'btn btn-danger' }}">
        <i class="ti ti-trash {{ config('layoutmodule.menu.icon') }}"></i> {{ __('layoutmodule::ui.delete') }}
    </button>
</form>
