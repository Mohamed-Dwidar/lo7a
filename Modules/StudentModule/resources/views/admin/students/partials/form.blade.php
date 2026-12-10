{{-- Student add / edit fields (admin). $student is null when adding (then also the friend's code). Rows: Name · Mobile · Email · College · Friend's code. --}}
<div class="row">
    @include('layoutmodule::partials.field', ['name' => 'name', 'label' => __('auth.attributes.name'), 'required' => true, 'value' => $student?->name,
        'attrs' => 'autofocus autocomplete=off maxlength=255'])
    @include('layoutmodule::partials.field', ['name' => 'phone', 'type' => 'tel', 'label' => __('auth.attributes.phone'), 'required' => true, 'value' => $student?->phone,
        'hint' => __('students.phone_hint'), 'attrs' => 'dir=ltr autocomplete=off inputmode=numeric placeholder=01xxxxxxxxx maxlength=13'])
    @include('layoutmodule::partials.field', ['name' => 'email', 'type' => 'email', 'label' => __('auth.attributes.email'), 'required' => true, 'value' => $student?->user?->email,
        'hint' => $student ? null : __('students.email_hint'), 'attrs' => 'dir=ltr autocomplete=off maxlength=255'])
    @include('layoutmodule::partials.field', ['name' => 'pickup_point_id', 'type' => 'select', 'label' => __('auth.attributes.pickup_point_id'), 'required' => true,
        'value' => $student?->pickup_point_id, 'options' => $colleges, 'placeholder' => __('ui.select')])
    @unless ($student)
        @include('layoutmodule::partials.field', ['name' => 'referral_code', 'label' => __('auth.attributes.referral_code'),
            'hint' => __('students.referral_hint'), 'attrs' => 'dir=ltr autocomplete=off maxlength=20 data-no-spaces'])
    @endunless
</div>
