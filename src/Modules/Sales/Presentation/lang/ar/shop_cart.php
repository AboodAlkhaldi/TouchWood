<?php

declare(strict_types=1);

// المبيعات في المتجر: السلة وبنودها وطرق إصلاحها (المواصفة §4.1 S3، S4).
return [
    'title' => 'السلة',
    'header' => 'السلة',
    // The header's count of products (its lines, shop-design.md Q2).
    'products' => ['zero' => ':count منتج', 'one' => 'منتج واحد', 'two' => 'منتجان', 'few' => ':count منتجات', 'many' => ':count منتجًا', 'other' => ':count منتج'],
    'pieces' => ['zero' => ':count قطعة', 'one' => 'قطعة واحدة', 'two' => 'قطعتان', 'few' => ':count قطع', 'many' => ':count قطعة', 'other' => ':count قطعة'],
    'empty' => 'سلتك فارغة حتى الآن، لنملأها بشيء يعجبك!',
    'continue' => 'متابعة التسوق',
    'best_sellers' => 'الأكثر مبيعًا',
    'mode' => ['RETAIL' => 'تجزئة', 'WHOLESALE' => 'جملة'],
    'line' => [
        'lines' => 'المنتجات في سلتك',
        'quantity' => 'عدد قطع :name',
        'less' => 'قطعة أقل',
        'more' => 'قطعة أكثر',
        'remove' => 'إزالة',
        'unit' => 'للقطعة',
        'no_price' => 'لا يوجد سعر بعد',
        'limits' => 'من :minimum إلى :maximum قطعة',
        'from' => ':minimum قطعة على الأقل',
    ],
    'problem' => [
        'NOT_AVAILABLE' => 'لم يعد متاحًا.',
        'NOT_FOR_YOUR_ACCOUNT' => 'لا يُباع لحسابك.',
        'BELOW_MINIMUM' => ':minimum قطعة على الأقل.',
        'ABOVE_MAXIMUM' => ':maximum قطعة على الأكثر.',
        'OUT_OF_STOCK' => 'نفد من المخزون.',
        'NOT_PRICED' => 'لم يُسعَّر بعد.',
        'set_to' => 'اجعلها :quantity',
    ],
    'notice' => [
        'title' => 'خرجت بعض المنتجات من سلتك عند تسجيل الدخول',
        'WHOLESALE' => 'الجملة لحسابات الشركات.',
        'NOT_FOR_YOUR_ACCOUNT' => 'لا يُباع لحسابك.',
        'close' => 'إغلاق',
    ],
    'coupon' => [
        'label' => 'رمز القسيمة',
        'apply' => 'تطبيق',
        'remove' => 'إزالة',
        'kept' => 'تُطبَّق القسيمة :code عند إتمام الطلب.',
        'kept_for' => 'تُطبَّق عند إتمام الطلب.',
        'sign_in' => 'سجّل الدخول لاستخدام قسيمة',
    ],
    'summary' => [
        'title' => 'الملخص',
        'subtotal' => 'المجموع الفرعي',
        'later' => 'سنحسب القسيمة والنقاط وضريبة القيمة المضافة عند إتمام الطلب.',
        'shipping' => 'الشحن',
        'shipping_later' => 'يُحسب عند إتمام الطلب',
        'checkout' => 'إتمام الطلب',
        'fix_first' => 'أصلح البنود المعلَّمة أولًا',
        'sign_in_first' => 'سجّل الدخول أو أنشئ حسابًا لإتمام الطلب. لا تقلق، ستبقى سلتك معك.',
        // The phone's Checkout bar (shop-design.md §7).
        'before_vat' => 'قبل الضريبة',
    ],
    // Why this account may not order yet, and its one fix (R1-17; §4.2 B12).
    'block' => [
        'ACCOUNT_NOT_ACTIVE' => 'لا يمكن لحسابك تقديم طلبات. تواصل معنا، ويسعدنا مساعدتك.',
        'EMAIL_UNVERIFIED' => 'خطوة سريعة: أكّد بريدك الإلكتروني لتتمكن من الطلب.',
        'PHONE_COUNTRY_NOT_SERVED' => 'عذرًا، لا يمكننا قبول الطلبات برقم جوال من هذه الدولة. غيّر رقم جوالك لتتمكن من الطلب.',
        'PHONE_UNVERIFIED' => 'خطوة سريعة: أكّد رقم جوالك لتتمكن من الطلب.',
        'COMPANY_NOT_APPROVED' => 'تحتاج شركتك إلى الاعتماد في هذا المتجر قبل أن تتمكن من الطلب.',
        'fix' => [
            'EMAIL_UNVERIFIED' => 'تأكيد البريد الإلكتروني',
            'PHONE_COUNTRY_NOT_SERVED' => 'تغيير رقم الجوال',
            'PHONE_UNVERIFIED' => 'تأكيد رقم الجوال',
            'COMPANY_NOT_APPROVED' => 'عرض شركتك',
        ],
    ],
    // Free shipping, the next gift and the points (R1-12 to R1-14).
    'extras' => [
        'add_more' => 'أضف',
        'for_free_shipping' => 'أخرى ويصبح الشحن علينا!',
        'ships_free' => 'خبر سار: شحن طلبك مجاني!',
        'free_bar' => 'التقدّم نحو الشحن المجاني',
        'spend_about' => 'أنفق نحو',
        'for_a_gift' => 'أخرى وتحصل على هدية مجانية!',
        'points' => ['zero' => 'يُكسبك هذا الطلب :count نقطة.', 'one' => 'يُكسبك هذا الطلب نقطة واحدة.', 'two' => 'يُكسبك هذا الطلب نقطتين.', 'few' => 'يُكسبك هذا الطلب :count نقاط.', 'many' => 'يُكسبك هذا الطلب :count نقطة.', 'other' => 'يُكسبك هذا الطلب :count نقطة.'],
    ],
    'skipped' => [
        'title' => 'لم نتمكن من إضافة بعض المنتجات مجددًا',
        'NOT_AVAILABLE' => 'لم يعد متاحًا.',
        'NOT_FOR_YOUR_ACCOUNT' => 'لا يُباع لحسابك.',
    ],
    'toast' => [
        'added' => 'أُضيف إلى السلة.',
        'removed' => 'أُزيل من سلتك.',
        'coupon_kept' => 'حُفظت القسيمة لإتمام الطلب.',
        'coupon_cleared' => 'أُزيلت القسيمة.',
    ],
];
