<?php

declare(strict_types=1);

// Sales in the shop: the cart, its lines and their fixes (sales.md §4.1 S3, S4).
return [
    'title' => 'Cart',
    'header' => 'Cart',
    // The header's count of products (its lines, shop-design.md Q2).
    'products' => ['zero' => ':count products', 'one' => ':count product', 'two' => ':count products', 'few' => ':count products', 'many' => ':count products', 'other' => ':count products'],
    'pieces' => ['zero' => ':count pieces', 'one' => ':count piece', 'two' => ':count pieces', 'few' => ':count pieces', 'many' => ':count pieces', 'other' => ':count pieces'],
    'empty' => 'Your cart\'s still empty. Let\'s find something you\'ll love!',
    'continue' => 'Continue Shopping',
    'best_sellers' => 'Best Sellers',
    'mode' => ['RETAIL' => 'Retail', 'WHOLESALE' => 'Wholesale'],
    'line' => [
        'lines' => 'Items in your cart',
        'quantity' => 'Pieces of :name',
        'less' => 'One piece less',
        'more' => 'One piece more',
        'remove' => 'Remove',
        'unit' => 'Each',
        'no_price' => 'No price yet',
        'limits' => ':minimum to :maximum pieces',
        'from' => 'At least :minimum pieces',
    ],
    'problem' => [
        'NOT_AVAILABLE' => 'No longer available.',
        'NOT_FOR_YOUR_ACCOUNT' => 'Not sold to your account.',
        'BELOW_MINIMUM' => 'At least :minimum pieces.',
        'ABOVE_MAXIMUM' => 'At most :maximum pieces.',
        'OUT_OF_STOCK' => 'Out of stock.',
        'NOT_PRICED' => 'Not priced yet.',
        'set_to' => 'Set to :quantity',
    ],
    'notice' => [
        'title' => 'Some items left your cart when you signed in',
        'WHOLESALE' => 'Wholesale is for company accounts.',
        'NOT_FOR_YOUR_ACCOUNT' => 'Not sold to your account.',
        'close' => 'Close',
    ],
    'coupon' => [
        'label' => 'Coupon code',
        'apply' => 'Apply',
        'remove' => 'Remove',
        'kept' => 'Coupon :code is applied at checkout.',
        'kept_for' => 'applied at checkout.',
        'sign_in' => 'Sign in to use a coupon',
    ],
    'summary' => [
        'title' => 'Summary',
        'subtotal' => 'Subtotal',
        'later' => 'We\'ll work out the coupon, points and VAT at checkout.',
        'shipping' => 'Shipping',
        'shipping_later' => 'Worked out at checkout',
        'checkout' => 'Checkout',
        'fix_first' => 'Fix the marked lines first',
        'sign_in_first' => 'Sign in or create an account to check out. Don\'t worry, your cart comes with you.',
        // The phone's Checkout bar (shop-design.md §7).
        'before_vat' => 'before VAT',
    ],
    // Why this account may not order yet, and its one fix (R1-17; §4.2 B12).
    'block' => [
        'ACCOUNT_NOT_ACTIVE' => 'Your account can\'t place orders. Contact us, and we\'ll be glad to help.',
        'EMAIL_UNVERIFIED' => 'One quick step: verify your email to start ordering.',
        'PHONE_COUNTRY_NOT_SERVED' => 'Sorry, we can\'t take orders with a phone number from this country. Change your phone number to order.',
        'PHONE_UNVERIFIED' => 'One quick step: verify your phone number to start ordering.',
        'COMPANY_NOT_APPROVED' => 'Your company needs to be approved in this store before it can order.',
        'fix' => [
            'EMAIL_UNVERIFIED' => 'Verify Email',
            'PHONE_COUNTRY_NOT_SERVED' => 'Change Phone',
            'PHONE_UNVERIFIED' => 'Verify Phone',
            'COMPANY_NOT_APPROVED' => 'View Your Company',
        ],
    ],
    // Free shipping, the next gift and the points (R1-12 to R1-14).
    'extras' => [
        'add_more' => 'Add',
        'for_free_shipping' => 'more and shipping\'s on us!',
        'ships_free' => 'Good news: your order ships free!',
        'free_bar' => 'Toward free shipping',
        'spend_about' => 'Spend about',
        'for_a_gift' => 'more and a free gift is yours!',
        'points' => ['zero' => 'This order earns you :count points.', 'one' => 'This order earns you :count point.', 'two' => 'This order earns you :count points.', 'few' => 'This order earns you :count points.', 'many' => 'This order earns you :count points.', 'other' => 'This order earns you :count points.'],
    ],
    'skipped' => [
        'title' => 'We couldn\'t add some items again',
        'NOT_AVAILABLE' => 'no longer available.',
        'NOT_FOR_YOUR_ACCOUNT' => 'not sold to your account.',
    ],
    'toast' => [
        'added' => 'Added to cart.',
        'removed' => 'Removed from your cart.',
        'coupon_kept' => 'Coupon kept for checkout.',
        'coupon_cleared' => 'Coupon removed.',
    ],
];
