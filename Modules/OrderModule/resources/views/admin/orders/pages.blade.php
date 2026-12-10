@extends(request()->ajax() ? 'layoutmodule::modal' : 'layoutmodule::admin.main')

{{-- The checked page count of one file: saving verifies the file and recalculates the order from its snapshots. --}}
@section('title', __('messages.orders.admin.pages_title', ['name' => $file->original_name]))

@section('content')
    <form method="POST" action="{{ route('admin.orders.files.pages.update', [$order->id, $file->id]) }}" data-ajax @unless (request()->ajax()) class="card-body" @endunless>
        @csrf
        @method('PUT')
        @if ($order->paid_amount !== null)
            <div class="alert alert-warning">{{ __('messages.orders.admin.pages_paid_hint') }}</div>
        @endif
        <div class="row">
            @include('layoutmodule::partials.field', ['name' => 'pages', 'type' => 'number', 'label' => __('messages.orders.attributes.pages'), 'required' => true,
                'value' => $file->pages, 'attrs' => 'min=1 max=' . (int) config('ordermodule.pdf.max_pages', 2000) . ' step=1 autofocus', 'hint' => __('messages.orders.admin.pages_hint')])
        </div>
        @include('layoutmodule::partials.form-actions', ['cancel' => route('admin.orders.show', $order->id)])
    </form>
@endsection
