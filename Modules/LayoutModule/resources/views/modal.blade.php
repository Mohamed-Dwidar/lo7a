{{--
    Layout of the popup (#app-modal in main.blade.php). A page opened with <a href="..." data-modal> is loaded by ajax
    and renders with this layout instead of the full page:
    @extends(request()->ajax() ? 'layoutmodule::modal' : 'layoutmodule::admin.main')
    Sections: title, actions (header buttons), content, modal-size (md | lg | xl, default md).
--}}
<div data-modal-size="@yield('modal-size', 'md')">
    <div class="modal-header gap-2">
        <h5 class="modal-title me-auto">@yield('title')</h5>
        <div class="app-modal__actions d-flex flex-wrap align-items-center gap-2">
            @yield('actions')
        </div>
        <button type="button" class="btn-close ms-0 app-modal__close" data-bs-dismiss="modal" aria-label="{{ __('layoutmodule::ui.close') }}"></button>
    </div>
    <div class="modal-body">
        @yield('content')
    </div>
</div>
