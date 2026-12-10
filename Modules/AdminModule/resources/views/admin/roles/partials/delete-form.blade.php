<form method="POST" action="{{ route('admin.roles.destroy', $role->id) }}" class="{{ !empty($menu) ? '' : 'd-inline' }}" data-ajax data-row="{{ $role->id }}"
    data-confirm="{{ __('roles.confirm_delete', ['name' => $role->name]) }}"
    data-confirm-title="{{ __('roles.confirm_delete_title') }}"
    data-confirm-button="{{ __('ui.delete') }}"
    data-confirm-variant="danger">
    @csrf
    @method('DELETE')
    <button type="submit" class="{{ !empty($menu) ? config('layoutmodule.menu.item') . ' text-danger' : 'btn btn-danger' }}"
        @disabled($role->users_count) title="{{ $role->users_count ? __('roles.in_use') : '' }}">
        <i class="ti ti-trash {{ config('layoutmodule.menu.icon') }}"></i> {{ __('ui.delete') }}
    </button>
</form>
