@extends(request()->ajax() ? 'layoutmodule::modal' : 'layoutmodule::admin.main')

{{-- Internal notes: never shown to the student. --}}
@section('title', __('messages.orders.admin.notes_title', ['code' => $order->code]))

@section('content')
    <form method="POST" action="{{ route('admin.orders.notes.update', $order->id) }}" data-ajax @unless (request()->ajax()) class="card-body" @endunless>
        @csrf
        @method('PUT')
        <div class="row">
            @include('layoutmodule::partials.field', ['name' => 'admin_notes', 'type' => 'textarea', 'rows' => 5, 'label' => __('messages.orders.admin.attributes.admin_notes'),
                'value' => $order->admin_notes, 'attrs' => 'maxlength=5000 dir=auto autofocus', 'hint' => __('messages.orders.admin.notes_hint')])
        </div>
        @include('layoutmodule::partials.form-actions', ['cancel' => route('admin.orders.show', $order->id)])
    </form>
@endsection
