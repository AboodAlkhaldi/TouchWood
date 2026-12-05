<?php

declare(strict_types=1);

/*
| Messages for errors owned by the Shared kernel and for generic HTTP failures.
| Each module keeps its own errors under its own translation namespace.
*/

return [
    'category' => [
        'not_found' => 'Not Found',
        'forbidden' => 'Not Allowed',
        'conflict' => 'Conflict',
        'invalid' => 'Invalid Request',
        'unsupported' => 'Unsupported',
        'too_large' => 'Too Large',
        'unavailable' => 'Unavailable',
    ],

    'unauthorized' => [
        'title' => 'Not Allowed',
        'detail' => 'You don\'t have permission for this. Ask an administrator if you need it.',
    ],

    'invalid_money' => [
        'title' => 'Invalid Amount',
        'detail' => 'Couldn\'t use this amount: it isn\'t valid. Check it and try again.',
    ],

    'validation_failed' => [
        'title' => 'Invalid Data',
        'detail' => 'Couldn\'t save: some of what you entered isn\'t valid. Check the marked fields.',
    ],

    'http' => [
        400 => 'Bad Request',
        403 => 'Not Allowed',
        404 => 'Page Not Found',
        405 => 'Method Not Allowed',
        409 => 'Conflict',
        413 => 'Too Large',
        415 => 'Unsupported',
        419 => 'Session Expired',
        422 => 'Invalid Request',
        429 => 'Too Many Requests',
        500 => 'Server Error',
        503 => 'Service Unavailable',
    ],

    // The admin panel's error page says the error's own sentence under its title; an error that wrote
    // none - an address that names nothing, say - says its status's (frontend.md §2.6).
    'page' => [
        // A page refused on permission reads as a page, not an action (owner, 2026-10-20).
        403 => 'You don\'t have access to this page.',
        404 => 'We couldn\'t find anything at this address. It may have been removed, or the link may be wrong.',
        409 => 'Couldn\'t open this page: something changed meanwhile. Reload it and try again.',
        413 => 'Couldn\'t open this page: what was sent is too large.',
        415 => 'Couldn\'t open this page: what was sent is in a format it doesn\'t accept.',
        422 => 'Couldn\'t open this page: something in its address isn\'t valid.',
    ],

    // A JSON problem's detail for an error that wrote no sentence: a call answers an action, not a page, so
    // its words are its own rather than the page's (stage 5 step 10).
    'json' => [
        403 => 'Couldn\'t do that: you don\'t have access to it.',
        404 => 'Couldn\'t do that: it can\'t be found. Reload and try again.',
        409 => 'Couldn\'t do that: something changed meanwhile. Reload and try again.',
        413 => 'Couldn\'t do that: what was sent is too large.',
        415 => 'Couldn\'t do that: what was sent is in a format we don\'t accept.',
        422 => 'Couldn\'t do that: some of what was sent isn\'t valid.',
    ],

    // The shop's error page (frontend.md §2.6): the same, in a shopper's words rather than the panel's
    // (owner, 2026-10-20), and its way back - the store's home. Its page ships this file.
    'shop' => [
        'back' => 'Back to the Store',
        // A shopper's headings where the panel's would read as the system's (owner, 2026-10-20); 404 keeps
        // the status's, "Page Not Found".
        'title' => [
            409 => 'Something Changed',
            413 => 'File Too Large',
            415 => 'File Type Not Accepted',
            422 => 'Check the Details',
        ],
        // Each ends with the fix (frontend.md §1.10). A page refused (403) says the 404's title and sentence,
        // so a refused page can't be told from a missing one (owner, 2026-10-20).
        'sentence' => [
            404 => 'We couldn\'t find this page. Check the address, or let\'s get you back to the store.',
            409 => 'This page changed while it was loading. Please reload it and try again.',
            413 => 'That file is too large to upload. Please choose a smaller one.',
            415 => 'We can\'t take this type of file. Please choose another one.',
            422 => 'Some details aren\'t quite right. Please check them and try again.',
        ],
    ],
];
