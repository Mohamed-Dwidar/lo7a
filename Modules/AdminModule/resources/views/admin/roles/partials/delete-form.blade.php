<form method="POST" action="{{ route('admin.roles.destroy', $role->id) }}" class="{{ !empty($menu) ? '' : 'd-inline' }}" data-ajax data-row="{{ $role->id }}"
    data-confirm="{{ __('adminmodule::roles.confirm_delete', ['name' => $role->name]) }}"
    data-confirm-title="{{ __('adminmodule::roles.confirm_delete_title') }}"
    data-confirm-button="{{ __('layoutmodule::ui.delete') }}"
    data-confirm-variant="danger">
    @csrf
    @method('DELETE')
    <button type="submit" class="{{ !empty($menu) ? config('layoutmodule.menu.item') . ' text-danger' : 'btn btn-danger' }}"
        @disabled($role->users_count) title="{{ $role->users_count ? __('adminmodule::roles.in_use') : '' }}">
        <i class="ti ti-trash {{ config('layoutmodule.menu.icon') }}"></i> {{ __('layoutmodule::ui.delete') }}
    </button>
</form>
