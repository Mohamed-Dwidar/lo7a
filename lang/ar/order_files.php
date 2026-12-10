<?php

// removing the files of old closed orders from the disk (OrderModule, super-admin)
return [
    'title' => 'ملفات الطلبات',
    'total' => 'حجم كل ملفات الطلبات',
    'hint' => 'يحذف ملفات الطلبات المسلّمة والتي لم تُستلم والملغاة التي لم تتغير حالتها منذ هذه المدة. الطلبات نفسها تبقى.',
    'days' => 'أقدم من',
    'unit_days' => 'يوم',
    'check' => 'تحقق',
    'found' => ':files في :orders، :size',
    'orders_count' => '{1} طلب واحد|{2} طلبين|[3,10] :count طلبات|[11,*] :count طلبًا',
    'none' => 'لا توجد ملفات للحذف في هذه المدة.',
    'delete' => 'حذف الملفات',
    'confirm_title' => 'حذف هذه الملفات؟',
    'confirm' => 'سيتم حذف :files (:size) من الخادم. لا يمكن التراجع.',
    'deleted' => 'تم حذف :files (:size).',
    'failed' => 'تعذر حذف :files.',
];
