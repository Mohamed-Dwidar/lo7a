<?php

// roles & permissions screen (AdminModule)
return [
    'title' => 'Roles & permissions',
    'add' => 'Add role',
    'edit' => 'Edit role: :name',
    'empty' => 'No roles yet.',
    'search' => 'Search by role name',
    'super_admin' => 'Super admin',
    'all_permissions' => 'All permissions',
    'no_permissions' => 'No permissions',
    'users_count' => 'Admins',
    'permissions' => 'Permissions',
    'select_all' => 'Select all',
    'created' => 'Role added.',
    'updated' => 'Role saved.',
    'deleted' => 'Role deleted.',
    'fixed' => 'The super admin role is fixed and cannot be edited or deleted.',
    'in_use' => 'This role is in use. Change the role of its admins first.',
    'confirm_create' => 'This role can then be given to admins.',
    'confirm_create_title' => 'Add this role?',
    'confirm_save' => 'The permissions of every admin with this role will change.',
    'confirm_save_title' => 'Save changes?',
    'confirm_delete' => 'The role ":name" will be deleted permanently.',
    'confirm_delete_title' => 'Delete this role?',
    'attributes' => [
        'name' => 'Role name',
        'permissions' => 'Permissions',
        'permissions.*' => 'Permission',
    ],
];
