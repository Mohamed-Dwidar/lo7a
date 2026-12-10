{{--
    One file of the admin order page: name, specs, pages × copies = boards, extras, price; Download, Check pages (unverified files only) and the
    "Printed" switch (saved by ajax, the progress and the "who · when" line follow: data-counter).
    @include('ordermodule::admin.orders.partials.file', ['order' => $order, 'file' => $file])
--}}
<li class="admin-file">
    <div class="admin-file__main">
        <div class="order-line__name">
            <i class="ti {{ $file->iconClass() }}" aria-hidden="true"></i> {{ $file->original_name }}
            @if ($file->isPurged())
                <span class="order-line__removed">{{ __('messages.orders.show.file_removed') }}</span>
            @endif
        </div>
        <div class="order-line__specs">{{ $file->paper_type_name }} · {{ $file->paper_size_name }} · {{ __('messages.orders.color_modes.' . $file->color_mode) }}</div>
        <div class="order-line__meta">
            {{ __('messages.orders.line_boards', [
                'pages' => trans_choice('messages.orders.pages_count', $file->pages, ['count' => $file->pages]),
                'copies' => trans_choice('messages.orders.copies_count', $file->copies, ['count' => $file->copies]),
                'boards' => trans_choice('messages.orders.boards_count', $file->boards(), ['count' => $file->boards()]),
            ]) }}
            · {{ __('messages.orders.specs.per_board', ['price' => Str::money($file->unit_price)]) }}
            @unless ($file->pages_verified)
                <span class="admin-file__unverified"><i class="ti ti-flag-3"></i> {{ __('messages.orders.admin.unverified') }}</span>
            @endunless
        </div>
        @foreach ($file->extras as $extra)
            <div class="order-line__extra">+ {{ $extra->name }} ({{ $extra->quantity }} × {{ Str::money($extra->price) }}) = {{ Str::money($extra->total) }}</div>
        @endforeach
    </div>
    <div class="order-line__total">{{ Str::money($file->line_total) }}</div>
    <div class="admin-file__actions">
        @unless ($file->isPurged())
            <a href="{{ route('admin.orders.files.download', [$order->id, $file->id]) }}" class="btn btn-sm btn-light-secondary"><i class="ti ti-download"></i> {{ __('messages.orders.show.download') }}</a>
        @endunless
        {{-- "Edit pages" of a verified file is hidden for now (user); the popup and its routes still work --}}
        @unless ($file->pages_verified)
            <a href="{{ route('admin.orders.files.pages.edit', [$order->id, $file->id]) }}" data-modal class="btn btn-sm btn-dark"><i class="ti ti-pencil"></i> {{ __('messages.orders.admin.check_pages') }}</a>
        @endunless
        <div class="admin-file__printed">
            @include('layoutmodule::partials.row-toggle', ['url' => route('admin.orders.files.printed', [$order->id, $file->id]), 'row' => $file->id, 'name' => 'printed',
                'checked' => $file->printed_at !== null, 'onLabel' => __('messages.orders.admin.printed'), 'offLabel' => __('messages.orders.admin.printed'), 'title' => __('messages.orders.admin.printed')])
            <span class="text-muted small" data-counter="printed-by-{{ $file->id }}">{{ $file->printed_at ? collect([$file->printedBy?->displayName(), Str::dateTime($file->printed_at)])->filter()->implode(' · ') : '' }}</span>
        </div>
    </div>
</li>
