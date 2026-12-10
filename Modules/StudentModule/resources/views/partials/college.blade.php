{{-- College (cards of the active pickup points), shared by register and the profile form. $student is null on register. --}}
@include('layoutmodule::partials.choice-cards', [
    'name' => 'pickup_point_id', 'label' => __('auth.attributes.pickup_point_id'), 'required' => true, 'value' => $student?->pickup_point_id,
    'options' => $colleges->mapWithKeys(fn ($college) => [$college->id => ['title' => $college->name, 'subtitle' => $college->address, 'icon' => 'ti-school']])->all(),
    'hint' => __('account.college_hint'), 'empty' => __('account.no_colleges'),
])
