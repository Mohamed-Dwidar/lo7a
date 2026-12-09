@extends('layoutmodule::admin.main')

{{-- Referral settings (SettingService page 'referrals'), same form as the site settings. --}}
@section('title', __('messages.referrals.settings_title'))

@section('content')
    <form method="POST" action="{{ route('admin.referrals.settings.update') }}" data-ajax class="card-body">
        @csrf
        @method('PUT')

        {{-- type | value | max / min in one row (the definitions' 'col') --}}
        @include('settingmodule::admin.settings.partials.groups')

        <div class="form-actions d-flex flex-wrap gap-2 mt-2">
            <button type="submit" class="btn btn-primary"><i class="ti ti-device-floppy"></i> {{ __('messages.ui.save') }}</button>
        </div>
    </form>
@endsection
