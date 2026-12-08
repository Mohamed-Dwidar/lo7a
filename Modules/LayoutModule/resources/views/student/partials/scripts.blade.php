{{-- JS of the student layouts: Bootstrap (navbar collapse / dropdown), jQuery, SweetAlert2 and custom.js. The admin template's script.js / theme.js are not loaded. --}}
<script>window.lo7a = { lang: @json(__('messages.js')) };</script>
<script src="{{ asset('assets/admin/js/plugins/popper.min.js') }}"></script>
<script src="{{ asset('assets/admin/js/plugins/bootstrap.min.js') }}"></script>
<script src="{{ asset('assets/vendor/jquery/jquery.min.js') }}"></script>
<script src="{{ asset('assets/admin/js/plugins/sweetalert2.all.min.js') }}"></script>
<script src="{{ asset('assets/js/custom.js') }}?v={{ filemtime(public_path('assets/js/custom.js')) }}"></script>
@stack('scripts')
