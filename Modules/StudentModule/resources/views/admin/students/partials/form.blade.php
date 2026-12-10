{{-- Student add / edit fields (admin). $student is null when adding (then also the friend's code). Rows: Name · Mobile · Email · College · Friend's code. --}}
<div class="row">
    @include('layoutmodule::partials.field', ['name' => 'name', 'label' => __('messages.auth.attributes.name'), 'required' => true, 'value' => $student?->name,
        'attrs' => 'autofocus autocomplete=off maxlength=255'])
    @include('layoutmodule::partials.field', ['name' => 'phone', 'type' => 'tel', 'label' => __('messages.auth.attributes.phone'), 'required' => true, 'value' => $student?->phone,
        'hint' => __('messages.students.phone_hint'), 'attrs' => 'dir=ltr autocomplete=off inputmode=numeric placeholder=01xxxxxxxxx maxlength=13'])
    @include('layoutmodule::partials.field', ['name' => 'email', 'type' => 'email', 'label' => __('messages.auth.attributes.email'), 'required' => true, 'value' => $student?->user?->email,
        'hint' => $student ? null : __('messages.students.email_hint'), 'attrs' => 'dir=ltr autocomplete=off maxlength=255'])
    @include('layoutmodule::partials.field', ['name' => 'pickup_point_id', 'type' => 'select', 'label' => __('messages.auth.attributes.pickup_point_id'), 'required' => true,
        'value' => $student?->pickup_point_id, 'options' => $colleges, 'placeholder' => __('messages.ui.select')])
    @unless ($student)
        @include('layoutmodule::partials.field', ['name' => 'referral_code', 'label' => __('messages.auth.attributes.referral_code'),
            'hint' => __('messages.students.referral_hint'), 'attrs' => 'dir=ltr autocomplete=off maxlength=20 data-no-spaces'])
    @endunless
</div>
