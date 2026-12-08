{{-- a userable's status (students / admins) as a badge: @include('layoutmodule::partials.status-badge', ['status' => 'active']) --}}
<span @class(['badge', 'bg-light-success' => $status === 'active', 'bg-light-danger' => $status !== 'active'])>{{ __('messages.ui.status.' . $status) }}</span>
