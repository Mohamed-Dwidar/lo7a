@extends('layoutmodule::admin.main')

{{-- Site settings, one section per group (SettingService::groups(): hidden features and other pages' keys are not in it). --}}
@section('title', __('messages.settings.title'))

@section('content')
    <form method="POST" action="{{ route('admin.settings.update') }}" data-ajax class="card-body">
        @csrf
        @method('PUT')

        @include('settingmodule::admin.settings.partials.groups')

        <div class="form-actions d-flex flex-wrap gap-2 mt-2">
            <button type="submit" class="btn btn-primary"><i class="ti ti-device-floppy"></i> {{ __('messages.ui.save') }}</button>
        </div>
    </form>
@endsection
