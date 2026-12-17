<?php

declare(strict_types=1);

/*
| The shop's own Content pages (content.md §4.5, H1-H7): the words around what staff type. Approved for now; the owner
| reads the whole site's wording later (reminder 16).
*/

return [
    'home' => [
        'banners' => 'العروض',
        'banner_of' => 'العرض :number من :count',
        'banner_previous' => 'العرض السابق',
        'banner_next' => 'العرض التالي',
        'all_projects' => 'كل المشاريع',
        'guides' => 'أدلة',
        'points_earn' => ':points نقطة لكل 1 :currency تنفقه',
        'points_off' => ':points نقطة تخصم 1 :currency',
    ],
    'blog' => [
        'title' => 'المدونة',
        'all' => 'الكل',
        'empty' => 'لا توجد مقالات بعد.',
        'categories' => 'التصنيفات',
    ],
    'projects' => [
        'title' => 'المشاريع',
    ],
    // changes-2026-12.md §2.3: عملاؤنا ووكلاؤنا وصفحة كل منهم (`partner` في الشيفرة). لا تُحمَّل الخريطة من Google إلا بعد الضغط على «عرض الخريطة».
    'partners' => [
        'title' => 'عملاؤنا ووكلاؤنا',
        'kind' => 'النوع',
        'country' => 'الدولة',
        'all_kinds' => 'كل الأنواع',
        'all_countries' => 'كل الدول',
        'empty' => 'لا يوجد عملاء ولا وكلاء يطابقون هذه الاختيارات.',
        'clear' => 'عرض الكل',
    ],
    'partner' => [
        'back' => 'عملاؤنا ووكلاؤنا',
        'kinds' => [
            'PARTNER' => 'عميل',
            'DEALERSHIP' => 'وكيل',
        ],
        'photos' => 'الصور',
        'viewer_title' => 'الصور',
        'contact' => 'التواصل',
        'phones' => 'أرقام الهاتف',
        'hours' => 'أوقات العمل',
        'website' => 'الموقع الإلكتروني',
        'address' => 'العنوان',
        'map' => 'الخريطة',
        'show_map' => 'عرض الخريطة',
        'map_note' => 'تُحمَّل الخريطة من خرائط Google عند الضغط على «عرض الخريطة».',
        'open_map' => 'فتح في خرائط Google',
        'map_title' => 'خريطة :name',
        'categories' => 'فئات عملنا عليها',
        'products' => 'المنتجات',
    ],
    'post' => [
        'published' => 'نُشر في :date',
        'products' => 'منتجات في هذا المقال',
        'back' => 'المدونة',
    ],
    'project' => [
        'photos' => 'الصور',
        'with' => 'مع :client',
        'client_site' => 'موقع العميل',
        'client_box' => 'العميل',
        'photo_open' => 'فتح الصورة :number من :total',
        'viewer_title' => 'صور المشروع',
        'viewer_previous' => 'الصورة السابقة',
        'viewer_next' => 'الصورة التالية',
        'viewer_count' => ':number من :total',
        // flags-2026-11.md S4.4: فيديوهات المشروع بعد صوره، ولا يُحمَّل مشغّل يوتيوب إلا عند الضغط على التشغيل.
        'video_play' => 'تشغيل الفيديو',
        'products' => 'المنتجات المستخدمة',
        'back' => 'المشاريع',
    ],
    // صفحة السياسة (flags-2026-11.md S3.2، F15): آخر تغيير لنصها. النص الذي لم يعد ساريًا في المتجر - نسخة سابقة، أو سياسة
    // أُلغي نشرها فيه - يقول ذلك، مع تواريخ سريانه فيه (قرارات المالك في 2026-11-20).
    'policy' => [
        'updated' => 'آخر تحديث :date',
        'old' => 'هذه نسخة قديمة من :title، ولم تعد سارية.',
        'in_force' => 'كانت سارية من :from إلى :to.',
        'current' => 'اقرأ النسخة الحالية من :kind',
    ],
    'campaign' => [
        'ends' => 'ينتهي :date',
        'empty' => 'لا توجد منتجات لعرضها الآن.',
    ],
];
