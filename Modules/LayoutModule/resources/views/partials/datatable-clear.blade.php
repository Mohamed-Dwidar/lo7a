{{-- Clear button of a DataTables filters form (enabled only when something is applied). --}}
<button type="reset" class="btn btn-light-secondary text-nowrap" data-clear-button disabled title="{{ __('messages.ui.clear_title') }}">
    <i class="ti ti-filter-off"></i> {{ __('messages.ui.clear') }}
    <span class="badge bg-primary rounded-pill" data-count hidden></span>
</button>
