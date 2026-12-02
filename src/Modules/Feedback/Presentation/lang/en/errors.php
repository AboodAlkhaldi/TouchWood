<?php

declare(strict_types=1);

// Feedback's error messages, by error type (feedback.{key}), and the names of the fields they point at
// (feedback.md §7).
return [
    'not_a_verified_purchase' => [
        'title' => 'Not a Verified Purchase',
        'detail' => 'You can review a product once it has been delivered to you.',
    ],
    'already_reviewed' => [
        'title' => 'Already Reviewed',
        'detail' => 'You\'ve already reviewed this product, thank you! A product can be reviewed only once.',
    ],
    'too_many_waiting_questions' => [
        'title' => 'Too Many Questions Waiting',
        'detail' => 'You have five questions waiting for an answer. You can ask again as soon as one is answered.',
    ],
    'wishlist_full' => [
        'title' => 'Wishlist Full',
        'detail' => 'Your wishlist already holds 500 items. Remove one to save another.',
    ],
    'invalid_moderation' => [
        'title' => 'Can\'t Do That Now',
        'detail' => 'This can\'t be done in its current state. Refresh the page and try again.',
    ],
    'review_not_found' => [
        'title' => 'Review Not Found',
        'detail' => 'We couldn\'t find this review in this store.',
    ],
    'question_not_found' => [
        'title' => 'Question Not Found',
        'detail' => 'We couldn\'t find this question in this store.',
    ],
    'reject_reason_not_found' => [
        'title' => 'Reason Not Found',
        'detail' => 'Couldn\'t find this ready reason.',
    ],
    'invalid_feedback_attribute' => [
        'title' => 'Check the Details',
        'detail' => 'The :attribute isn\'t valid. Check it and try again.',
    ],

    'fields' => [
        'rating' => 'rating',
        'body' => 'text',
        'answer' => 'answer',
        'reason' => 'reason',
        'product' => 'product',
        'variant' => 'variant',
        'store' => 'store',
        'locale' => 'language',
        'status' => 'status',
        'after' => 'place in the list',
        'text_ar' => 'Arabic text',
        'text_en' => 'English text',
        'reasons' => 'ready reasons',
        'ids' => 'chosen items',
        'action' => 'action',
    ],
];
