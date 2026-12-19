<?php

declare(strict_types=1);

// إعدادات المدفوعات كما تسميها صفحة الإعدادات (PaymentsSettings، payments.md §5).
return [
    'module' => 'المدفوعات',

    'timers.window_minutes' => 'الوقت في صفحة البنك (بالدقائق)',
    'timers.wait_minutes' => 'انتظار رد البنك بعده (بالدقائق)',
    'timers.hold_minutes' => 'مدة الحجز لدفع بلا رد (بالدقائق)',
    'transfer.check_hours' => 'ساعات مراجعة التحويل البنكي',
    'bank.iban' => 'رقم الآيبان الذي يحوّل إليه العملاء',
    'bank.name' => 'اسم البنك',
    'bank.holder' => 'اسم صاحب الحساب',

    // طرق الدفع، ستة مفاتيح (WaysToPaySettings، changes-2026-12.md §1.2): للمشرف الأعلى.
    'ways.individual.online' => 'الأفراد: الدفع الإلكتروني',
    'ways.individual.transfer' => 'الأفراد: التحويل البنكي',
    'ways.individual.staff' => 'الأفراد: تواصل الموظفين',
    'ways.company.online' => 'الشركات: الدفع الإلكتروني',
    'ways.company.transfer' => 'الشركات: التحويل البنكي',
    'ways.company.staff' => 'الشركات: تواصل الموظفين',

    // بجانب مفتاح مفعّل لا تعمل طريقته، وبجانب تواصل الموظفين حين يُعرض رغم إيقافه (§1.2 #2، #3).
    'note.gateway_off' => 'بوابة الدفع متوقفة',
    'note.no_gateway' => 'بوابة الدفع غير مُعدّة',
    'note.key_rejected' => 'بوابة الدفع متوقفة: رفضت MyFatoorah مفتاحها',
    'note.no_bank_account' => 'الحساب البنكي غير مكتمل',
    'note.staff_anyway' => 'يُعرض رغم ذلك: لا يمكن عرض أي طريقة أخرى',

    // سطر القسم (PaymentsSettingsLine، §1.2، gap 8.8): الجزآن يفصل بينهما " · ".
    'line.online.off' => 'الدفع الإلكتروني: متوقف — تُعرض طرق المتجر الأخرى عند إتمام الطلب حتى إعداد بوابة الدفع',
    'line.online.test' => 'الدفع الإلكتروني: وضع الاختبار — لا تُؤخذ أموال حقيقية',
    'line.online.on' => 'الدفع الإلكتروني: مفعّل',
    'line.online.key_rejected' => 'الدفع الإلكتروني: متوقف — رفضت MyFatoorah المفتاح؛ تُعرض طرق المتجر الأخرى عند إتمام الطلب حتى حفظ مفتاح جديد',
    'line.bank_transfer.on' => 'التحويل البنكي: مفعّل',
    'line.bank_transfer.off' => 'التحويل البنكي: متوقف مؤقتًا — عبّئ الثلاثة كلها لتفعيله.',
    // The ways offered now, per account type, after the two above (changes-2026-12.md §1.3, P3).
    'line.ways.individuals' => 'الأفراد: :ways',
    'line.ways.companies' => 'الشركات: :ways',
    'line.ways.online' => 'الدفع الإلكتروني',
    'line.ways.transfer' => 'التحويل البنكي',
    'line.ways.staff' => 'تواصل الموظفين',
    'line.ways.and' => '، ',
];
