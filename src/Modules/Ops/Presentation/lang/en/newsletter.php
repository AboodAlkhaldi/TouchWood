<?php

declare(strict_types=1);

// The shop's newsletter box and the page its confirmation link opens (ops.md §1.9). Wording approved for
// now (owner, 2026-11-01; full review at the end).
return [
    'box' => [
        'title' => 'Our Newsletter',
        'text' => 'Be the first to get our offers and news by email.',
        'email' => 'Email address',
        'action' => 'Subscribe',
        'sent' => 'Almost there! Open the link we just emailed you to finish subscribing.',
        // New (2026-11-05), not yet approved (ops.md §4.15 O11; owner, 2026-11-05).
        'sign_in' => 'Sign In',
        // Every plural form either language has, so both files say the same things (TranslationKeysTest).
        'too_many' => [
            'zero' => 'Too many tries. Try again in :count minutes.',
            'one' => 'Too many tries. Try again in :count minute.',
            'two' => 'Too many tries. Try again in :count minutes.',
            'few' => 'Too many tries. Try again in :count minutes.',
            'many' => 'Too many tries. Try again in :count minutes.',
            'other' => 'Too many tries. Try again in :count minutes.',
        ],
        'failed' => 'Couldn\'t subscribe just now. Try again.',
    ],
    'confirm' => [
        'title' => 'Confirm Your Subscription',
        'text' => 'One last step: confirm you\'d like our newsletter at this email address.',
        'action' => 'Confirm',
        'done' => 'You\'re in! Every newsletter has a link to unsubscribe, whenever you like.',
        // New (2026-11-05), not yet approved (ops.md §4.15 O13; owner, 2026-11-05).
        'shop' => 'Go to the Shop',
        'failed' => 'That didn\'t go through. Try again.',
    ],
];
