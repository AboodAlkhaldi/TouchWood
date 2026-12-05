<?php

declare(strict_types=1);

// The unsubscribe pages (ops.md §1.3, §3; owner, 2026-10-30): one button each. Wording
// approved for now (owner, 2026-10-31; full review at the end).
return [
    'unsubscribe' => [
        'title' => 'Unsubscribe from Offers and News',
        'text' => 'Stop receiving offers and news by email. Don\'t worry: messages about your orders and your account will still reach you.',
        'action' => 'Unsubscribe',
        'done' => 'You\'re unsubscribed. You can switch offers and news back on in your account whenever you like.',
        // New (2026-11-05), not yet approved: said when the request doesn't go through (ops.md §4.15 O13; owner, 2026-11-05).
        'failed' => 'That didn\'t go through. Try again.',
    ],
    'leave' => [
        'title' => 'Leave the Newsletter',
        'text' => 'Sorry to see you go. Stop receiving our newsletter at this email address.',
        'action' => 'Unsubscribe',
        'done' => 'You\'re unsubscribed, and we\'ll miss you! You can sign up again at any time.',
        'failed' => 'That didn\'t go through. Try again.',
    ],
];
