<?php

// custom.js + datatables.js, given to them as window.lo7a.lang (layoutmodule::partials.body-scripts)
return [
    'confirm_title' => 'هل أنت متأكد؟',
    'yes' => 'نعم',
    'cancel' => 'إلغاء',
    'page_not_found' => 'غير موجودة، ربما تم حذفها',
    'page_forbidden' => 'ليس لديك صلاحية لفتحها',
    'server_error' => 'خطأ في الخادم :status',
    'page_error' => 'خطأ في الصفحة: :message',
    'page_failed' => 'تعذر فتح الصفحة (:reason).',
    'check_data' => 'من فضلك راجع البيانات.',
    'record_not_found' => 'هذا السجل غير موجود، ربما تم حذفه.',
    'forbidden' => 'ليس لديك صلاحية لهذا الإجراء.',
    'error' => 'حدث خطأ، حاول مرة أخرى.',
    'connection' => 'تعذر الاتصال بالخادم، حاول مرة أخرى.',
    'copied' => 'تم النسخ.',
    'copy_failed' => 'تعذر النسخ، انسخه يدوياً.',
    'table' => [
        'empty' => 'لا توجد بيانات.',
        'zero' => 'لا توجد نتائج مطابقة للبحث.',
        'loading' => 'جاري التحميل...',
        'length' => '_MENU_ في الصفحة',
        'info' => 'عرض _START_ إلى _END_ من _TOTAL_ سجل',
        'info_empty' => 'لا توجد سجلات',
        'info_filtered' => '(من أصل _MAX_)',
        'first' => '«',
        'last' => '»',
        'next' => '‹',
        'previous' => '›',
        'drag' => 'اسحب لتغيير الترتيب',
        'failed' => 'تعذر تحميل البيانات، حاول مرة أخرى.',
    ],
    // order-alerts.js and its switches
    'new_order' => [
        'title' => 'طلب جديد :code',
        'more' => '+ :count طلبات جديدة أخرى',
        'close' => 'إغلاق',
        // what this browser does with a switch
        'state' => [
            'on' => 'مفعّل',
            'off' => 'متوقف',
            'blocked' => 'محظور من المتصفح',
            'ask' => 'غير مسموح به في هذا المتصفح بعد',
            'insecure' => 'يحتاج إلى HTTPS',
            'unsupported' => 'هذا المتصفح لا يدعمه',
        ],
        // the browser's notification permission, in words (My account, the banner)
        'permission' => [
            'granted' => 'مسموح بها في هذا المتصفح.',
            'ask' => 'غير مسموح بها في هذا المتصفح بعد.',
            'blocked' => 'محظورة في هذا المتصفح. للسماح بها: اضغط على الأيقونة في بداية شريط العنوان، وافتح إعدادات الموقع، واجعل الإشعارات مسموحة، ثم أعد تحميل الصفحة.',
            'insecure' => 'إشعارات سطح المكتب تحتاج إلى HTTPS، وستعمل على الموقع الفعلي.',
            'unsupported' => 'هذا المتصفح لا يدعم إشعارات سطح المكتب.',
        ],
    ],
];
