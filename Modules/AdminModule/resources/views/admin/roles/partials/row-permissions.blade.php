@if ($fixed)
    <span class="badge bg-light-primary">{{ __('adminmodule::roles.all_permissions') }}</span>
@elseif ($role->permissions->isEmpty())
    <span class="text-muted">{{ __('adminmodule::roles.no_permissions') }}</span>
@else
    @foreach ($role->permissions as $permission)
        <span class="badge bg-light-secondary">{{ $labels[$permission->name] ?? $permission->name }}</span>
    @endforeach
@endif
