<?php

declare(strict_types=1);

// ما تعرضه صفحات الدخول والحساب بعد كل خطوة، في لوحة الإدارة وفي المتجر. الشاشات نفسها (المرحلة
// 2ب، الخطوة 1) تقرأ من هذا الملف: لا توجد ملفات ترجمة منفصلة للواجهة، فتُكتب العبارة مرة واحدة
// وتُستعمل في الجهتين.
return [
    'registered' => 'أهلًا بك! حسابك جاهز. أكّد بريدك الإلكتروني من الرسالة التي أرسلناها إليك، وإن لم تصلك، اضغط «أكّد بريدك الإلكتروني» لرابط جديد',
    'registered_email_not_sent' => 'تم إنشاء الحساب، لكن تعذّر إرسال رسالة التأكيد الآن. اضغط «أكّد بريدك الإلكتروني» لاحقًا لرابط جديد',
    'verification_sent' => 'تم إرسال رابط التأكيد',
    'email_verified' => 'تم تأكيد بريدك الإلكتروني',
    'code_sent' => 'تم إرسال الرمز إلى جوالك',
    'reset_link_sent' => 'تم إرسال رابط إعادة التعيين، إن كان هذا البريد لحساب لدينا',
    'password_reset' => 'تم تغيير كلمة المرور. سجّل الدخول بكلمة المرور الجديدة',
    'password_changed' => 'تم تغيير كلمة المرور، وسُجّل الخروج من كل جلسة أخرى',
    'email_changed' => 'تم تغيير بريدك الإلكتروني. سجّل الدخول بالبريد الجديد من فضلك',
    'invitation_accepted' => 'تم إنشاء حسابك',
    'signed_out' => 'تم تسجيل خروجك',

    // الشاشات (A1–A9).
    'sign_in' => 'تسجيل الدخول',
    'sign_in_subtitle' => 'لوحة الإدارة.',
    'sign_out' => 'تسجيل الخروج',
    // The shopper's menu in the shop's header (owner's #4, 2026-10-02).
    'my_account' => 'حسابي',
    // The button that unfolds the account's list on a phone (owner, 2026-10-29).
    'account_menu' => 'قائمة الحساب',
    'email' => 'بريد العمل',
    'password' => 'كلمة المرور',
    'forgot_password' => 'إعادة تعيين كلمة المرور',
    'back_to_sign_in' => 'العودة لتسجيل الدخول',

    'phone_title' => 'رقم جوالك',
    'phone_subtitle' => 'سنرسل إليه رمزًا لإتمام الدخول.',
    'phone' => 'رقم الجوال',
    'phone_hint' => 'مع رمز الدولة، مثل ‎+966551112233.',
    'send_code' => 'أرسل الرمز',

    'code_title' => 'أدخل الرمز',
    'code_sent_to' => 'أرسلنا الرمز إلى :phone.',
    // The code field's one label: shadcn's InputOTP is one input, not a box per digit.
    'code_label' => 'رمز واتساب',
    'code_incomplete' => 'أدخل أرقام الرمز كلها (:count).',
    'trust_browser' => 'الوثوق بهذا المتصفح لمدة :hours ساعة',
    'confirm' => 'التحقق من الرمز',
    'resend' => 'إرسال رمز آخر',
    'resend_in' => 'رمز آخر بعد :seconds ثانية',

    'forgot_title' => 'اختيار كلمة مرور جديدة',
    'forgot_subtitle' => 'لا تقلق، سنرسل إليك رابطًا على بريدك لاختيار كلمة مرور جديدة.',
    'send_link' => 'أرسل الرابط',

    'reset_title' => 'كلمة المرور الجديدة',
    'new_password' => 'كلمة المرور الجديدة',
    'confirm_password' => 'أعد كتابة كلمة المرور',
    'password_rule' => 'لا تقل عن :count محرفًا.',
    'save_password' => 'حفظ كلمة المرور',

    'invitation_title' => 'إعداد حسابك',
    'invitation_subtitle' => 'أهلًا بك يا :name.',
    'accept_invitation' => 'إنشاء حسابي',

    'email_change_title' => 'تأكيد بريدك الجديد',
    'email_change_subtitle' => 'لا يتغيّر شيء حتى تضغط الزر.',

    /*
    | شاشات المتجر نفسها (F3–F6). مفاتيح مستقلة عن مفاتيح اللوحة لأن العبارات تختلف: للمتسوّق بريد
    | إلكتروني لا بريد عمل، وهو يدخل إلى حسابه هو لا إلى لوحة إدارة.
    */
    'shop_sign_in_subtitle' => 'أهلًا بعودتك! حسابك وعناوينك وطلباتك بانتظارك.',
    'customer_email' => 'البريد الإلكتروني',
    'first_name' => 'الاسم الأول',
    'last_name' => 'اسم العائلة',
    'remember_me' => 'أبقني مسجّل الدخول :days يومًا',
    'no_account' => 'ليس لديك حساب؟',
    'create_account' => 'إنشاء حساب',
    'have_account' => 'لديك حساب بالفعل؟',

    'register_title' => 'إنشاء حساب',
    'register_subtitle' => 'حساب واحد لكل الدول التي نبيع فيها.',
    'account_type' => 'نوع الحساب',
    'account_type_individual' => 'لي',
    'account_type_individual_hint' => 'تتسوّق لنفسك.',
    'account_type_company' => 'لشركتي',
    'account_type_company_hint' => 'بيانات الشركة ومستنداتها تأتي بعد ذلك.',
    'account_type_permanent' => 'اختر بعناية، فلا يمكن تغيير هذا الاختيار لاحقًا.',
    'account_type_required' => 'اختر نوع الحساب.',
    // The store's published policies by their names, each a link opening its page (flags-2026-11.md S3.4); a policy
    // the store has not published is its plain name.
    'terms_accept' => 'أوافق على :terms و:privacy.',
    // Why Create Account is grayed until the box is ticked (owner, 2026-11-27).
    'terms_needed' => 'ضع علامة في المربع للموافقة على الشروط.',
    'terms_name' => 'الشروط والأحكام',
    'privacy_name' => 'سياسة الخصوصية',
    // مربع العروض (التعديل 79؛ ops.md §4.15 O12)، جديدة 2026-11-05، لم تُعتمد بعد.
    'marketing_consent' => 'أرسلوا إليّ العروض والأخبار',

    'verify_title' => 'تأكيد بريدك الإلكتروني',
    'verify_subtitle' => 'يصل الرابط إلى هذا العنوان:',
    'verify_link_hours' => 'الرابط صالح :count ساعة.',
    'verify_what_next' => 'إلى أن تؤكّده، تصفّح بحرية واملأ سلتك، وستتمكن من الطلب بعد التأكيد.',
    'verify_resend' => 'إعادة إرسال الرابط',
    'verify_pending' => 'أكّد بريدك الإلكتروني',
    'passwords_differ' => 'كلمتا المرور غير متطابقتين.',

    // تطلبها شاشات Geist (frontend.md 1.10): عناوين الحالات الفارغة، وأسباب الأزرار المعطّلة،
    // وكلمات النوافذ نفسها.
    'confirm_new_email' => 'تأكيد البريد الجديد',
    'resend_wait_reason' => 'يمكنك طلب رمز جديد بعد انتهاء الانتظار.',

    // The authenticator app at sign-in (amendment 91).
    'app_title' => 'أدخل الرمز من التطبيق',
    'app_subtitle' => 'افتح تطبيق المصادقة وأدخل الرمز المكوّن من 6 أرقام الظاهر فيه.',
    'app_code_label' => 'رمز التطبيق',
    'use_recovery_code' => 'استخدام رمز استرداد بدلًا منه',
    'use_app_code' => 'استخدام رمز التطبيق بدلًا منه',
    'recovery_title' => 'أدخل رمز استرداد',
    'recovery_subtitle' => 'كل رمز استرداد يعمل مرة واحدة. أدخل أحد الرموز التي حفظتها عند إعداد التطبيق.',
    'recovery_code_label' => 'رمز الاسترداد',
    'recovery_code_incomplete' => 'أدخل رمز الاسترداد.',
    'set_up_app_first' => 'أعدّ تطبيق المصادقة أولًا.',
];
