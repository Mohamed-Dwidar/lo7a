<form method="POST" action="{{ route('admin.students.destroy', $student->id) }}" class="page-actions__danger" data-ajax
    data-confirm="{{ __('students.confirm_delete', ['name' => $student->name]) }}"
    data-confirm-title="{{ __('students.confirm_delete_title') }}"
    data-confirm-button="{{ __('ui.delete') }}"
    data-confirm-variant="danger">
    @csrf
    @method('DELETE')
    <button type="submit" class="btn btn-sm btn-outline-danger"><i class="ti ti-trash"></i> {{ __('ui.delete') }}</button>
</form>
