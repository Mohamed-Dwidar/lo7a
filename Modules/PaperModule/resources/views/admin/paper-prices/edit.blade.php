@extends('layoutmodule::admin.main')

{{-- The price matrix: rows = paper sizes, columns = paper types (a B&W and a Color input side by side). Empty = not available. --}}
@section('title', __('messages.paper_prices.title'))

@section('actions')
    <a href="{{ route('admin.paper_types.index') }}" class="btn btn-light-secondary"><i class="ti ti-stack-2"></i> {{ __('messages.paper_types.title') }}</a>
    <a href="{{ route('admin.paper_sizes.index') }}" class="btn btn-light-secondary"><i class="ti ti-dimensions"></i> {{ __('messages.paper_sizes.title') }}</a>
@endsection

@section('content')
    <form method="POST" action="{{ route('admin.paper_prices.update') }}" data-ajax class="card-body">
        @csrf
        @method('PUT')

        @if ($types->isEmpty() || $sizes->isEmpty())
            <p class="text-muted mb-0">{{ __('messages.paper_prices.empty') }}</p>
        @else
            <p class="text-muted">{{ __('messages.paper_prices.help') }}</p>

            <div class="table-responsive">
                <table class="table table-bordered align-middle price-matrix">
                    <thead>
                        <tr>
                            <th scope="col" rowspan="2" class="price-matrix__corner">{{ __('messages.paper_prices.corner') }}</th>
                            @foreach ($types as $type)
                                <th scope="colgroup" colspan="2" class="text-center">
                                    {{ $type->name }}
                                    @unless ($type->is_active)
                                        <span class="badge bg-light-danger">{{ __('messages.ui.status.inactive') }}</span>
                                    @endunless
                                </th>
                            @endforeach
                        </tr>
                        <tr>
                            @foreach ($types as $type)
                                <th scope="col" class="price-matrix__option">{{ __('messages.paper_prices.bw') }}</th>
                                <th scope="col" class="price-matrix__option">{{ __('messages.paper_prices.color') }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($sizes as $size)
                            <tr>
                                <th scope="row" class="price-matrix__size">
                                    {{ $size->name }}
                                    @unless ($size->is_active)
                                        <span class="badge bg-light-danger">{{ __('messages.ui.status.inactive') }}</span>
                                    @endunless
                                </th>
                                @foreach ($types as $type)
                                    @php($price = $prices->get($type->id . '-' . $size->id))
                                    @foreach (['bw' => 'price_bw', 'color' => 'price_color'] as $option => $column)
                                        <td class="price-matrix__cell">
                                            {{-- the price with its currency after it --}}
                                            <div class="input-group input-group-sm price-matrix__input">
                                                <input type="number" name="prices[{{ $type->id }}][{{ $size->id }}][{{ $option }}]"
                                                    value="{{ $price?->{$column} }}" step="0.01" min="0" dir="ltr" inputmode="decimal"
                                                    placeholder="{{ __('messages.paper_prices.not_available') }}"
                                                    class="{{ config('layoutmodule.form.input') }} form-control-sm"
                                                    aria-label="{{ __('messages.paper_prices.cell', ['type' => $type->name, 'size' => $size->name, 'option' => __('messages.paper_prices.' . $option)]) }}">
                                                <span class="input-group-text">{{ __('messages.ui.currency') }}</span>
                                            </div>
                                        </td>
                                    @endforeach
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="form-actions d-flex flex-wrap gap-2 mt-2">
                <button type="submit" class="btn btn-primary"><i class="ti ti-device-floppy"></i> {{ __('messages.paper_prices.save') }}</button>
            </div>
        @endif
    </form>
@endsection
