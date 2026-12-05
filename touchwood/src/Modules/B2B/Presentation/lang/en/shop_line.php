<?php

declare(strict_types=1);

// The line under the shop's header for a company account that cannot order (b2b.md §4.4), each a
// link to the company page (CompanyShopperLine). Nothing once approved.
return [
    'continue' => 'Continue Company Application',
    'finish' => 'Finish and Send Company Application',
    'pending' => 'We\'re reviewing your account. Meanwhile, browse the store and fill your cart; you can order as soon as it\'s approved.',
    'rejected' => 'Your company application wasn\'t approved this time. See why, and apply again whenever you\'re ready.',
    'suspended' => 'Your company account is suspended: :reason',
    // A company in another store, none here: each store approves its own (amendment 19(c)).
    'apply_here' => 'To order here, apply in this store first. Each store approves its own companies.',
];
