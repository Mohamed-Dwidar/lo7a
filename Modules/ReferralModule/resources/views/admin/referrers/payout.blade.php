@extends(request()->ajax() ? 'layoutmodule::modal' : 'layoutmodule::admin.main')

{{-- Pay out the referrer's whole balance: the amount is shown, never sent. --}}
@section('title', __('messages.referrals.pay_out_title', ['name' => $student->name]))

@section('content')
    @if ((float) $student->balance > 0)
        <form method="POST" action="{{ route('admin.referrals.payout.store', $student->id) }}" data-ajax @unless (request()->ajax()) class="card-body" @endunless
            data-confirm="{{ __('messages.referrals.confirm_pay_out', ['amount' => Str::money($student->balance), 'name' => $student->name]) }}"
            data-confirm-title="{{ __('messages.referrals.confirm_pay_out_title') }}"
            data-confirm-button="{{ __('messages.referrals.pay_out') }}"
            data-confirm-variant="success">
            @csrf
            <div class="row">
                <div class="col-12 mb-3">
                    <label class="{{ config('layoutmodule.form.label') }}" for="payout-amount">{{ __('messages.referrals.payout_attributes.amount') }}</label>
                    <div class="input-group field-number">
                        <input type="text" id="payout-amount" class="{{ config('layoutmodule.form.input') }}" value="{{ number_format((float) $student->balance, 2) }}" readonly dir="ltr">
                        <span class="input-group-text">{{ __('messages.ui.currency') }}</span>
                    </div>
                    <div class="{{ config('layoutmodule.form.hint') }}">{{ __('messages.referrals.amount_hint') }}</div>
                </div>
                @include('layoutmodule::partials.field', ['name' => 'method', 'type' => 'select', 'label' => __('messages.referrals.payout_attributes.method'), 'required' => true,
                    'options' => collect($methods)->mapWithKeys(fn ($method) => [$method => __('messages.referrals.methods.' . $method)])->all(),
                    'placeholder' => __('messages.ui.select'), 'wrapperClass' => 'col-md-6', 'narrow' => true])
                @include('layoutmodule::partials.field', ['name' => 'reference', 'label' => __('messages.referrals.payout_attributes.reference'), 'attrs' => 'maxlength=255 dir=auto',
                    'hint' => __('messages.referrals.reference_hint'), 'wrapperClass' => 'col-md-6'])
                @include('layoutmodule::partials.field', ['name' => 'notes', 'type' => 'textarea', 'label' => __('messages.referrals.payout_attributes.notes'), 'attrs' => 'maxlength=1000'])
            </div>

            <div class="form-actions d-flex flex-wrap gap-2 mt-2">
                <button type="submit" class="btn btn-primary"><i class="ti ti-cash"></i> {{ __('messages.referrals.pay_out') }}</button>
                @if (request()->ajax())
                    <button type="button" data-bs-dismiss="modal" class="btn btn-light-secondary">{{ __('messages.ui.cancel') }}</button>
                @else
                    <a href="{{ route('admin.referrals.show', $student->id) }}" class="btn btn-light-secondary">{{ __('messages.ui.cancel') }}</a>
                @endif
            </div>
        </form>
    @else
        <p class="text-muted mb-0 @unless (request()->ajax()) card-body @endunless">{{ __('messages.referrals.nothing_to_pay') }}</p>
    @endif
@endsection
