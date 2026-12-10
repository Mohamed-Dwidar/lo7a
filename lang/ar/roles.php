<?php

// roles & permissions screen (AdminModule)
return [
    'title' => 'الأدوار والصلاحيات',
    'add' => 'إضافة دور',
    'edit' => 'تعديل الدور: :name',
    'empty' => 'لا توجد أدوار.',
    'search' => 'ابحث باسم الدور',
    'super_admin' => 'مدير عام',
    'all_permissions' => 'كل الصلاحيات',
    'no_permissions' => 'بدون صلاحيات',
    'users_count' => 'عدد المديرين',
    'permissions' => 'الصلاحيات',
    'select_all' => 'تحديد الكل',
    'created' => 'تمت إضافة الدور.',
    'updated' => 'تم حفظ الدور.',
    'deleted' => 'تم حذف الدور.',
    'fixed' => 'دور المدير العام ثابت ولا يمكن تعديله أو حذفه.',
    'in_use' => 'هذا الدور مستخدم، غيّر دور المديرين أولاً.',
    'confirm_create' => 'سيمكن اختيار هذا الدور للمديرين.',
    'confirm_create_title' => 'إضافة هذا الدور؟',
    'confirm_save' => 'ستتغير صلاحيات كل المديرين بهذا الدور.',
    'confirm_save_title' => 'حفظ التعديلات؟',
    'confirm_delete' => 'سيتم حذف الدور ":name" نهائياً.',
    'confirm_delete_title' => 'حذف هذا الدور؟',
    'attributes' => [
        'name' => 'اسم الدور',
        'permissions' => 'الصلاحيات',
        'permissions.*' => 'الصلاحية',
    ],
];
