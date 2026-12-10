{{--
    The admin orders table (needs can:orders and layoutmodule::partials.datatable-assets): the orders list and the student page.
    ['url' => route('admin.orders.data', [...]), 'filters' => '#form-id' (optional), 'order' => '[[1, "asc"]]' (JSON, written as is),
     'showStudent' => false (no Student column; default true)]
--}}
<div class="table-responsive">
    <table class="table table-hover data-table orders-table" data-datatable data-row-link data-url="{{ $url }}"
        @isset($filters) data-filters="{{ $filters }}" @endisset data-order='{!! $order !!}' data-empty="{{ __('messages.orders.admin.empty') }}">
        <thead>
            <tr>
                <th data-data="code_html" data-name="code">{{ __('messages.orders.attributes.code') }}</th>
                @if ($showStudent ?? true)
                    <th data-data="student_html" data-name="student" data-class="align-middle text-wrap">{{ __('messages.orders.admin.attributes.student') }}</th>
                @endif
                <th data-data="delivery_html" data-name="delivery_at">{{ __('messages.orders.admin.attributes.delivery_at') }}</th>
                <th data-data="boards_html" data-name="boards">{{ __('messages.orders.admin.attributes.boards') }}</th>
                <th data-data="destination_html" data-orderable="false" data-class="align-middle text-wrap">{{ __('messages.orders.attributes.destination') }}</th>
                <th data-data="total_text" data-name="total">{{ __('messages.orders.attributes.total') }}</th>
                <th data-data="payment_html" data-orderable="false">{{ __('messages.orders.admin.attributes.payment') }}</th>
                <th data-data="status_html" data-orderable="false" data-fit>{{ __('messages.orders.attributes.status') }}</th>
            </tr>
        </thead>
    </table>
</div>
