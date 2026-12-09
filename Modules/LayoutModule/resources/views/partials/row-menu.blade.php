{{--
    Row actions as a "more" drop menu (Bootstrap dropdown).
    @include('layoutmodule::partials.row-menu', [
        'links' => [['label' => 'Edit', 'icon' => 'ti-pencil', 'url' => route(...), 'modal' => true, 'can' => 'orders'], ...],
                   (modal: open it in the popup; blank: a new tab; can: shown only with that permission)
        'actions' => [['view' => 'module::...delete-form', 'data' => ['model' => $model], 'can' => 'orders'], ...],  (rendered with 'menu' => true)
    ])
--}}
@php
    $links = array_values(array_filter($links ?? [], fn ($link) => empty($link['can']) || Gate::allows($link['can'])));
    $actions = array_values(array_filter($actions ?? [], fn ($action) => empty($action['can']) || Gate::allows($action['can'])));
@endphp
@if ($links || $actions)
    <div class="dropdown text-end row-menu">
        <button type="button" class="btn btn-sm btn-link-secondary avtar avtar-s" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" title="{{ __('messages.ui.actions') }}">
            <i class="ti ti-dots-vertical f-18"></i>
        </button>
        <div class="dropdown-menu dropdown-menu-end">
            @foreach ($links as $link)
                <a href="{{ $link['url'] }}" @if (!empty($link['modal'])) data-modal @endif @if (!empty($link['blank'])) target="_blank" rel="noopener" @endif class="{{ config('layoutmodule.menu.item') }}">
                    <i class="ti {{ $link['icon'] }} {{ config('layoutmodule.menu.icon') }}"></i> {{ $link['label'] }}
                </a>
            @endforeach
            @if ($links && $actions)
                <div class="dropdown-divider"></div>
            @endif
            @foreach ($actions as $action)
                @include($action['view'], ($action['data'] ?? []) + ['menu' => true])
            @endforeach
        </div>
    </div>
@endif
