<?php

declare(strict_types=1);

/*
| The daily report's words (ops.md §1.11), approved for now (owner, 2026-10-31; full review at the end). Numbers are written
| in Latin digits (owner, 2026-10-06); :placeholders are filled in the view.
*/
return [
    'title' => 'Daily report',
    'email' => [
        'subject' => 'Daily report — :store — :day',
        'hello' => 'Hello :name,',
        'attached' => 'The daily report of :store for :day, until the time you chose, is attached.',
        'kept' => 'It is kept in the panel under Daily reports, to open again as it is.',
    ],
    'all_stores' => 'All stores',
    'switched_off' => 'Switched off',
    'today_until' => 'Today, from midnight until :time',
    'whole_day' => 'The whole day, midnight to midnight',
    'made_at' => 'Made :date at :time',
    'timezone' => 'Times in :zone',
    'page' => 'Page',
    'of' => 'of',
    'store_section' => 'Store',
    'none' => 'None',

    'cards' => [
        'revenue' => 'Revenue without VAT',
        'orders' => 'Orders',
        'average' => 'Average order',
        'new_customers' => 'New customers',
    ],

    'compare' => [
        'title' => 'Today against yesterday, same hours',
        'today' => 'Today',
        'yesterday' => 'Yesterday',
        'change' => 'Change',
        'orders' => 'Orders',
        'revenue' => 'Revenue without VAT',
        'new_customers' => 'New customers',
    ],

    'sales' => [
        'title' => 'Sales',
        'orders' => 'Orders',
        'placed' => 'Placed',
        'counted' => 'Counted as sales',
        'cancelled' => 'Cancelled',
        'rejected' => 'Rejected',
        'came_back' => 'Came back',
        'individuals' => 'By individuals',
        'companies' => 'By companies',
        'amounts' => 'Amounts',
        'revenue' => 'Revenue without VAT',
        'vat' => 'VAT',
        'revenue_with_vat' => 'Revenue with VAT',
        'shipping' => 'Shipping charged',
        'refunds' => 'Refunds',
        'average' => 'Average order (without VAT)',
        'if_refunds' => 'Revenue if the waiting refunds go through',
        'with_vat_if_refunds' => 'Revenue with VAT if the waiting refunds go through',
        'waiting_note' => 'Revenue is after the refunds of the returns asked today and completed; the refunds still waiting, below, come off only in the "if the waiting refunds go through" lines.',
        'waiting_title' => 'Waiting refunds',
        'order' => 'Order',
        'estimate' => 'Estimated refund',
        'estimate_vat' => 'Its VAT, estimated',
    ],

    'money' => [
        'title' => 'Money received',
        'payments_in' => 'Payments in',
        'refunds_out' => 'Refunds sent',
        'way' => 'Way',
        'records' => 'Records',
        'amount' => 'Amount',
        'ways' => [
            'ONLINE' => 'Online',
            'BANK_TRANSFER' => 'Bank transfers',
            'OTHER' => 'Other',
        ],
        'total' => 'Total',
        'transfers_waiting' => 'Transfers waiting',
        // A report read after its day: this one figure is as it stands now, not as it stood that day (owner, 2026-11-01).
        'transfers_waiting_now' => 'Transfers waiting (as of now, not that day)',
        'transfers_waiting_line' => 'Orders: :orders, owed :amount',
        'transfers_overdue' => 'Transfers overdue',
        'transfers_overdue_now' => 'Transfers overdue (as of now, not that day)',
        // The dealerships' money, apart from the store's (changes-2026-12.md §3.8 #4, P16): only with some that day.
        'dealerships' => [
            'title' => 'Dealerships\' money',
            'line' => 'Orders paid to the dealerships',
            'orders' => 'Orders',
            'revenue' => 'Revenue',
            'paid_to' => 'Paid to the dealerships',
            'refunds_through' => 'Refunds through them',
            'note' => 'Customers pay these orders to the dealerships: none of it is money the store received, and none is in the payments above. Their orders and revenue are in the store\'s figures.',
        ],
        'no_money' => 'No money moved today.',
    ],

    'products' => [
        'title' => 'Products',
        'top_sizes' => 'The 10 sizes sold most',
        'product' => 'Product',
        'units' => 'Units',
        'revenue' => 'Revenue',
        'by_category' => 'Revenue per category',
        'category' => 'Category',
        'no_category' => 'No category',
        'no_sales' => 'No sizes sold today.',
    ],

    'customers' => [
        'title' => 'Customers',
        'new_individuals' => 'New individuals',
        'new_companies' => 'New companies',
        'applications_submitted' => 'Company applications submitted',
        'applications_approved' => 'Company applications approved',
    ],

    'stock' => [
        'title' => 'Stock',
        'became_low' => 'Sizes that became low',
        'ran_out' => 'Sizes that ran out',
        'came_back' => 'Sizes back in stock',
        'reads' => 'Stock reads from the store system',
        'reads_done' => 'Reads done',
        'reads_failed' => 'Reads failed',
        'problems' => 'Problems opened',
        'not_complete' => 'Older than Sync keeps: not complete.',
    ],

    'promotions' => [
        'title' => 'Promotions and points',
        'coupons_used' => 'Coupons used',
        'coupon_discount' => 'Their discount',
        'points_given' => 'Points given',
        'points_spent' => 'Points spent',
        'other_points' => 'Other point changes',
        'entries' => 'Entries',
        'points' => 'Points',
        'kinds' => [
            'REDEMPTION_RETURNED' => 'Spent points returned (order cancelled or returned)',
            'EARNING_REVERSED' => 'Earned points taken back (order cancelled or returned)',
            'DEDUCTED' => 'Deducted by hand',
            'EXPIRED' => 'Expired',
        ],
    ],

    'feedback' => [
        'title' => 'Feedback',
        'new_reviews' => 'New reviews',
        'new_questions' => 'New questions',
        'waiting_questions' => 'Questions waiting for an answer',
    ],

    'searches' => [
        'title' => 'Searches',
        'searches' => 'Searches',
        'no_results' => 'Searches with no results',
        'top' => 'Searched most',
        'top_no_results' => 'Found nothing',
        'phrase' => 'Phrase',
        'times' => 'Times',
        'none' => 'No searches today.',
    ],

    'month' => [
        'title' => 'Month to date',
        'since' => 'From the 1st until the end of this report',
        'orders' => 'Orders',
        'revenue' => 'Revenue without VAT',
        'new_customers' => 'New customers',
    ],

    'totals' => [
        'title' => 'All stores — totals per currency',
        'note' => 'Each currency apart, never converted.',
        'stores' => 'Stores: :count',
        'payments_in' => 'Payments in',
    ],
];
