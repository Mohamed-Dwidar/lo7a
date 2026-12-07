{{--
    DataTables for a list page: @include('layoutmodule::partials.datatable-assets')
    Then mark the table with data-datatable (see public/assets/js/datatables.js).
    DataTables 2.0 + its Bootstrap 5 styling, local copies from the template (public/assets/admin/js/plugins).
--}}
@once
    @push('styles')
        <link rel="stylesheet" href="{{ asset('assets/admin/css/plugins/dataTables.bootstrap5.min.css') }}">
    @endpush
    @push('scripts')
        <script src="{{ asset('assets/admin/js/plugins/dataTables.min.js') }}"></script>
        <script src="{{ asset('assets/admin/js/plugins/dataTables.bootstrap5.min.js') }}"></script>
        <script src="{{ asset('assets/js/datatables.js') }}?v={{ filemtime(public_path('assets/js/datatables.js')) }}"></script>
    @endpush
@endonce
