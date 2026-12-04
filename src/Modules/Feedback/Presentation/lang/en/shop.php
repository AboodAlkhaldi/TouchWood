<?php

declare(strict_types=1);

// Feedback in the shop: the product page's parts, its dialogs, and the account's pages (feedback.md §4.1 F5–F8).
return [
    'rating' => [
        'stars' => ':rating out of 5 stars',
        'count' => ['zero' => '(:count reviews)', 'one' => '(:count review)', 'two' => '(:count reviews)', 'few' => '(:count reviews)', 'many' => '(:count reviews)', 'other' => '(:count reviews)'],
        'to_reviews' => 'Go to reviews',
    ],
    'reviews' => [
        'title' => 'Reviews',
        'none' => 'No reviews yet. Tried it? Share what you think.',
        'none_with' => 'No :star-star reviews.',
        'breakdown' => 'Reviews by stars',
        'bar' => ':star stars: :count',
        'only' => 'Show :star-star reviews only',
        'showing' => 'Showing :star-star reviews only.',
        'clear' => 'Show all reviews',
        'write' => 'Write a Review…',
        'written' => 'You\'ve reviewed this product. Thanks for sharing!',
    ],
    'mark' => [
        'VERIFIED_PURCHASE' => 'Verified purchase',
        'RETURNED' => 'Returned',
    ],
    'questions' => [
        'title' => 'Questions',
        'none' => 'No answered questions yet. Have one? Ask us.',
        'ask' => 'Ask a Question…',
        'sign_in' => 'Sign in to ask',
        'answer_by' => ':store team',
    ],
    'author' => ':first :initial.',
    'deleted_customer' => 'Deleted customer',
    'save' => [
        'save' => 'Save',
        'saved' => 'Saved',
        'add' => 'Save :name',
        'remove' => 'Remove :name from favourites',
    ],
    'write' => [
        'title' => 'Write a Review',
        'description' => 'Your review will appear once we approve it.',
        'stars' => 'Your rating',
        'star' => ['zero' => ':count stars', 'one' => ':count star', 'two' => ':count stars', 'few' => ':count stars', 'many' => ':count stars', 'other' => ':count stars'],
        'body' => 'Your review',
        'submit' => 'Submit Review',
    ],
    'ask' => [
        'title' => 'Ask a Question',
        'description' => 'We\'ll answer here, and you\'ll find it in your account too.',
        'body' => 'Your question',
        'submit' => 'Submit Question',
    ],
    'date' => [
        'week' => 'a week ago',
    ],
    'my' => [
        'reviews' => [
            'title' => 'My Reviews',
            'subtitle' => 'The reviews you wrote, in every store',
            'empty' => 'You haven\'t written a review yet. Your opinion helps other shoppers.',
        ],
        'questions' => [
            'title' => 'My Questions',
            'subtitle' => 'The questions you asked, in every store',
            'empty' => 'No questions yet. Have a question about a product? Ask it on its page.',
        ],
        'wishlist' => [
            'title' => 'Favourites',
            'subtitle' => 'The products you saved, by store',
            'empty' => 'Nothing saved yet. Tap the heart on any product to save it here.',
            'store_off' => 'This store is closed for now.',
        ],
        'in_store' => 'In :store',
        'not_available' => 'Not available now',
    ],
    'review_status' => [
        'PENDING' => 'Waiting for approval',
        'APPROVED' => 'Published',
        'REJECTED' => 'Not published',
        'UNPUBLISHED' => 'Unpublished',
    ],
    'question_status' => [
        'PENDING' => 'Waiting for an answer',
        'ANSWERED' => 'Answered',
        'REJECTED' => 'Not published',
        'UNPUBLISHED' => 'Unpublished',
    ],
    'reason' => 'The store\'s reason: :reason',
    'toast' => [
        'reviewed' => 'Thanks for your review! It\'ll appear once we approve it.',
        'asked' => 'Thanks for asking! We\'ll answer here and in your account.',
        'saved' => 'Saved to your favourites.',
        'removed' => 'Removed from favourites.',
        'sign_in_to_save' => 'Sign in, and we\'ll save it for you.',
    ],
];
