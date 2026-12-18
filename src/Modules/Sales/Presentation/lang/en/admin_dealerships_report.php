<?php

declare(strict_types=1);

// The Dealerships report (changes-2026-12.md §3.8 #2; owner 2026-12-17, R4-2 (c)): each dealership's money side by side.
return [
    'title' => 'Dealerships',
    'subtitle' => 'Each dealership\'s orders and money, side by side.',
    'store' => 'Store',
    'from' => 'From',
    'to' => 'To',
    'days' => 'Days',
    'any_date' => 'Choose Days',
    'preset_today' => 'Today',
    'preset_week' => 'Last 7 Days',
    'preset_month' => 'Last 30 Days',
    'preset_month_to_date' => 'Month to Date',
    'days_helper' => 'Days are read in the store\'s own time.',
    'show' => 'Show',
    'dealership' => 'Dealership',
    'orders' => 'Orders',
    'orders_total' => 'Orders total',
    'paid_to' => 'Paid to the dealership',
    'refunds_through' => 'Refunds through the dealership',
    'unassigned' => 'Unassigned (no dealership yet)',
    'total' => 'Total',
    'empty_title' => 'No Dealerships',
    'empty' => 'This store has no dealership switched on, and none had orders or money in these days.',
    'carriers' => 'This store delivers by carriers now: only the dealerships it had are listed.',
    'note' => 'Orders placed in these days that count, with what customers pay. Paid and refunded: what was recorded for these days. None of it is money the store received.',
];
