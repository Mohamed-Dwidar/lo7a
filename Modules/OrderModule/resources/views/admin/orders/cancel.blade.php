@extends(request()->ajax() ? 'layoutmodule::modal' : 'layoutmodule::admin.main')

{{-- Cancel the order; the reason is kept in its log. --}}
@section('title', __('messages.orders.admin.cancel_title', ['code' => $order->code]))

@section('content')
    <form method="POST" action="{{ route('admin.orders.cancel.update', $order->id) }}" data-ajax @unless (request()->ajax()) class="card-body" @endunless>
        @csrf
        @method('PATCH')
        <div class="row">
            @include('layoutmodule::partials.field', ['name' => 'reason', 'type' => 'textarea', 'rows' => 3, 'label' => __('messages.orders.admin.attributes.reason'), 'required' => true,
                'attrs' => 'maxlength=1000 dir=auto autofocus', 'hint' => __('messages.orders.admin.log_hint')])
        </div>
        <div class="form-actions d-flex flex-wrap gap-2 mt-2">
            <button type="submit" class="btn btn-danger"><i class="ti ti-x"></i> {{ __('messages.orders.cancel') }}</button>
            @if (request()->ajax())
                <button type="button" data-bs-dismiss="modal" class="btn btn-light-secondary">{{ __('messages.ui.close') }}</button>
            @else
                <a href="{{ route('admin.orders.show', $order->id) }}" class="btn btn-light-secondary">{{ __('messages.ui.close') }}</a>
            @endif
        </div>
    </form>
@endsection
