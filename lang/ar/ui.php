<?php

// shared layout / partials (LayoutModule)
return [
    'site_name' => 'لوحة',
    'tagline' => 'اطبع لوحاتك واستلمها في كليتك',
    'dashboard' => 'الرئيسية',
    'welcome' => 'أهلاً، :name',
    'profile' => 'الحساب',
    'my_account' => 'حسابي',
    'logout' => 'تسجيل الخروج',
    'all_rights' => 'جميع الحقوق محفوظة.',
    'save' => 'حفظ',
    'cancel' => 'إلغاء',
    'close' => 'إغلاق',
    'add' => 'إضافة',
    'edit' => 'تعديل',
    'delete' => 'حذف',
    'actions' => 'الإجراءات',
    'search' => 'بحث',
    'clear' => 'مسح',
    'clear_title' => 'مسح البحث والفلاتر',
    'all' => 'الكل',
    'select' => '- اختر -',
    'money' => ':amount ج.م',
    'currency' => 'ج.م',
    // human dates (Str::date / Str::dateTime / Str::shortDate, PHP date letters, translated by Carbon)
    'formats' => [
        'date' => 'l، j F Y',
        'short_date' => 'l، j F',
        'time' => 'g:i A',
        'date_time' => ':date · :time',   // a no-break space keeps the dot with the date when the line wraps
    ],
    'reordered' => 'تم حفظ الترتيب.',
    'yes' => 'نعم',
    'error' => 'خطأ',
    'created_at' => 'تاريخ الإضافة',
    'inactive_suffix' => '(غير نشط)',
    'list_separator' => '، ',
    'units' => [
        'percent' => '%',
        'mb' => 'ميجابايت',
        'mm' => 'مم',
        'hours' => 'ساعات',
    ],
    'status' => [
        'active' => 'نشط',
        'inactive' => 'غير نشط',
    ],
    'toggle' => [
        'on' => 'نشط',
        'off' => 'غير نشط',
        'activate' => 'اضغط للتفعيل',
        'deactivate' => 'اضغط للإيقاف',
    ],
    'menu' => [
        'orders' => 'الطلبات',
        'main' => 'الرئيسية',
        'system' => 'إدارة النظام',
        'pricing_settings' => 'الأسعار والإعدادات',
        'referrals' => 'الإحالات',
        'discounts' => 'الخصومات',
    ],
];
