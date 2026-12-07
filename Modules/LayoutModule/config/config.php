<?php

return [
    'name' => 'LayoutModule',

    /*
     * Form element classes of the template (Light Able / Bootstrap 5, from the DESIGN reference).
     * Use them through layoutmodule::partials.field or config('layoutmodule.form.input') etc.
     */
    'form' => [
        'label' => 'form-label',
        'input' => 'form-control',
        'input_lg' => 'form-control form-control-lg',
        'select' => 'form-select',
        'textarea' => 'form-control',
        'checkbox' => 'form-check-input input-primary',
        'checkbox_label' => 'form-check-label',
        'switch' => 'form-check-input',
        'hint' => 'form-text text-muted',
        'error' => 'invalid-feedback d-block',
        // added to the field when it has an error (server side and custom.js ajax errors)
        'invalid' => 'is-invalid',
    ],

    /*
     * Row actions menu (Bootstrap dropdown), used by layoutmodule::partials.row-menu.
     */
    'menu' => [
        'item' => 'dropdown-item d-flex align-items-center gap-2',
        'icon' => 'ti f-18',
    ],
];
