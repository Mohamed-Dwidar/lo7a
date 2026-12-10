<?php

// paid extras (ExtraModule, can:pricing; create / delete / name / applies to / delivery fee: super-admin)
return [
    'title' => 'الإضافات',
    'add' => 'إضافة خدمة إضافية',
    'edit' => 'تعديل الإضافة: :name',
    'empty' => 'لا توجد إضافات.',
    'search' => 'ابحث بالاسم',
    'all_applies_to' => 'الملفات والطلبات',
    // list cells / headers
    'price_per' => [
        'file' => ':price لكل ملف',
        'order' => ':price لكل طلب',
    ],
    'delivery_fee_header' => 'رسوم التوصيل (لكل طلب)',
    'applies_to' => [
        'file' => 'لكل ملف (× النسخ)',
        'order' => 'مرة واحدة لكل طلب',
    ],
    'delivery_fee_hint' => 'تضاف مرة واحدة لرسوم توصيل الطلب إذا استخدمها أي ملف. 0 = بدون.',
    'active_hint' => 'الإضافات غير النشطة لا تظهر في الطلبات الجديدة.',
    'created' => 'تمت إضافة الخدمة.',
    'updated' => 'تم حفظ الإضافة.',
    'deleted' => 'تم حذف الإضافة.',
    'activated' => 'تم تفعيل الإضافة.',
    'deactivated' => 'تم إيقاف الإضافة.',
    'confirm_delete' => 'سيتم حذف ":name".',
    'confirm_delete_title' => 'حذف هذه الإضافة؟',
    'attributes' => [
        'name' => 'الاسم',
        'applies_to' => 'تُحسب على',
        'price' => 'السعر',
        'delivery_fee' => 'رسوم التوصيل',
        'is_active' => 'نشط',
    ],
];
