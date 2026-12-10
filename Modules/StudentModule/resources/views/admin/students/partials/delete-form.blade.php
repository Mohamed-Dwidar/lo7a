<form method="POST" action="{{ route('admin.students.destroy', $student->id) }}" class="page-actions__danger" data-ajax
    data-confirm="{{ __('messages.students.confirm_delete', ['name' => $student->name]) }}"
    data-confirm-title="{{ __('messages.students.confirm_delete_title') }}"
    data-confirm-button="{{ __('messages.ui.delete') }}"
    data-confirm-variant="danger">
    @csrf
    @method('DELETE')
    <button type="submit" class="btn btn-sm btn-outline-danger"><i class="ti ti-trash"></i> {{ __('messages.ui.delete') }}</button>
</form>
