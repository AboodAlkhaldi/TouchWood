<?php

declare(strict_types=1);

// ما يُسمّى به عمل وحدة العمليات في الطابور على شاشة المهام الفاشلة (frontend.md E7).
return [
    'send_daily_report_email' => 'إعداد التقرير اليومي لإرساله بالبريد في الوقت الذي اختاره قارئه',
    'deliver_daily_report' => 'إرسال تقرير يومي بالبريد',
    'prune_daily_reports' => 'حذف التقارير اليومية الأقدم من اثني عشر شهرًا',
    'prune_ops_log' => 'حذف الإشعارات والرسائل المرسلة والأحداث المعالجة الأقدم من اثني عشر شهرًا',
    'prune_written_messages' => 'حذف رسائل الموظفين والإشعارات الأقدم من اثني عشر شهرًا، والاشتراكات غير المؤكدة في النشرة',
    'start_due_notices' => 'بدء إرسال إشعارات العروض التي حان وقتها',
    'send_broadcast_batch' => 'إرسال إشعار أو رسالة موظف إلى مجموعة من العملاء',
    'send_broadcast_email' => 'إرسال إشعار أو رسالة موظف بالبريد إلى عميل واحد',
    'sync_subscriber' => 'تحديث مشترك النشرة لدى مزوّد النشرة',
    'remove_newsletter_contact' => 'إزالة بريد من قائمة النشرة لدى مزوّد النشرة',
    'read_brevo_unsubscribes' => 'بدء القراءة الليلية لمن ألغى اشتراكه لدى مزوّد النشرة',
    'read_brevo_list_unsubscribes' => 'قراءة من ألغى اشتراكه في قائمة نشرة واحدة لدى مزوّد النشرة',
    'withdraw_marketing_consent' => 'إيقاف العروض والأخبار لعميل ألغى اشتراكه',
    'refresh_newsletter_subscription' => 'تحديث مكان العميل في قائمة النشرة',
    'forget_anonymized_customer' => 'حذف إشعارات العميل المحذوف ورسائله واشتراكه في النشرة',
    'tell_customer_about_order' => 'إبلاغ العميل بما حدث لطلبه',
    'tell_customer_about_return' => 'إبلاغ العميل بما حدث لطلب الإرجاع',
    'tell_customer_about_money' => 'إبلاغ العميل بإرسال استرداد أو استلام دفعة',
    'tell_customer_about_payment_request' => 'إرسال رابط دفع المتبقي من الطلب إلى العميل',
    'tell_customers_about_coupon' => 'إبلاغ العملاء بقسيمة أُعطيت لهم',
    'tell_customer_about_points' => 'إبلاغ العميل بتغيّر نقاطه',
    'tell_customer_about_feedback' => 'إبلاغ العميل بما حدث لسؤاله أو تقييمه',
    'tell_dealership_about_order' => 'إبلاغ الوكيل بما حدث لطلب يوصله',
    'alert_staff' => 'تنبيه موظفي المتجر',
    'start_campaign_notice' => 'بدء إرسال إشعار العرض الخاص بحملة انطلقت',
    'send_event_email' => 'إرسال رسالة أو تنبيه بالبريد الإلكتروني إلى شخص واحد',
    'send_dealership_email' => 'مراسلة الوكيل بالبريد بشأن طلب',
    'send_event_sms' => 'إرسال تنبيه عاجل عن مفتاح الدفع إلى مدير عام عبر واتساب',
    'send_event_whats_app' => 'إرسال تحديث طلب إلى عميل عبر واتساب',
    'handle_whats_app_status' => 'تعليم رسالة واتساب بأنها فشلت حين يبلغ واتساب أنها لم تصل',
    'handle_whats_app_message' => 'الرد على شخص راسل رقم واتساب',
    'remind_expiring_points' => 'تذكير العملاء الذين تنتهي نقاطهم بعد 7 أيام',
];
