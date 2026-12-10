<form method="POST" action="{{ route('admin.paper_types.destroy', $paperType->id) }}" class="{{ !empty($menu) ? '' : 'd-inline' }}" data-ajax data-row="{{ $paperType->id }}"
    data-confirm="{{ __('paper_types.confirm_delete', ['name' => $paperType->name]) }}"
    data-confirm-title="{{ __('paper_types.confirm_delete_title') }}"
    data-confirm-button="{{ __('ui.delete') }}"
    data-confirm-variant="danger">
    @csrf
    @method('DELETE')
    <button type="submit" class="{{ !empty($menu) ? config('layoutmodule.menu.item') . ' text-danger' : 'btn btn-danger' }}">
        <i class="ti ti-trash {{ config('layoutmodule.menu.icon') }}"></i> {{ __('ui.delete') }}
    </button>
</form>
