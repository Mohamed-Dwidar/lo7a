{{-- JS of the template + jQuery (local) + SweetAlert2 (local) + public/assets/js/custom.js --}}
<script src="{{ asset('assets/admin/js/plugins/popper.min.js') }}"></script>
<script src="{{ asset('assets/admin/js/plugins/simplebar.min.js') }}"></script>
<script src="{{ asset('assets/admin/js/plugins/bootstrap.min.js') }}"></script>
<script src="{{ asset('assets/admin/js/icon/custom-font.js') }}"></script>
<script src="{{ asset('assets/admin/js/script.js') }}"></script>
<script src="{{ asset('assets/admin/js/theme.js') }}"></script>
<script src="{{ asset('assets/admin/js/plugins/feather.min.js') }}"></script>
<script src="{{ asset('assets/vendor/jquery/jquery.min.js') }}"></script>
<script src="{{ asset('assets/admin/js/plugins/sweetalert2.all.min.js') }}"></script>
<script src="{{ asset('assets/js/custom.js') }}?v={{ filemtime(public_path('assets/js/custom.js')) }}"></script>
