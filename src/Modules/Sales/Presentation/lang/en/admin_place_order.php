<?php

declare(strict_types=1);

// Staff place an order for a customer (changes-2026-12.md §4.3): the page opened from the Cart section of a customer's page.
return [
    'title' => 'Place an Order',
    'subtitle' => 'For :name in :store, from their cart as it is',
    'back' => 'Back to the customer',
    'test' => 'This store is in test mode: the order is numbered apart and left out of every figure.',
    'cart' => [
        'title' => 'The cart',
        'empty' => 'Nothing in the customer\'s cart in this store.',
        'as_is' => 'The cart\'s lines as they are. Staff never change them.',
    ],
    'address' => [
        'title' => 'Delivery address',
        'none' => 'The customer has no complete saved address in this store. They add one in their account.',
        'default' => 'Default',
        'incomplete' => 'Incomplete',
    ],
    'delivery' => [
        'title' => 'Delivery',
        'pending' => 'No carrier delivers to this address. Our team sets the shipping fee later.',
        'free' => 'Free',
        'dealership' => 'Delivered by :name',
        'to_arrange' => 'No dealership serves this area yet. Delivery is to be arranged.',
        'fee_agreed' => 'Delivery fee: agreed with the dealership.',
        'pays_dealership' => 'The customer pays the dealership.',
    ],
    'way' => [
        'title' => 'Way to pay',
        'ONLINE' => 'Send a pay-online link',
        'ONLINE_hint' => 'The order is placed, and a link to pay online, open for 60 minutes, is sent to the customer at once.',
        'BANK_TRANSFER' => 'Bank transfer',
        'STAFF_CONTACT' => 'Our team contacts the customer',
    ],
    'summary' => [
        'title' => 'Summary',
        'subtotal' => 'Subtotal',
        'shipping' => 'Shipping',
        'shipping_later' => 'Set later',
        'vat' => 'VAT',
        'total' => 'Total',
        'no_discounts' => 'No coupon and no points on an order placed for a customer.',
    ],
    'blockers' => [
        'title' => 'Before you place it',
        'refused' => 'This order can\'t be placed:',
        'STORE_OFF' => 'The store is switched off and takes no orders.',
        'ACCOUNT_BLOCKED' => 'The customer\'s account is blocked.',
        'ACCOUNT_DELETING' => 'The customer asked for their account to be deleted.',
        'ACCOUNT_ANONYMIZED' => 'The customer\'s account was deleted.',
        'PHONE_NOT_ACCEPTED' => 'The customer\'s phone isn\'t confirmed. Only the customer can confirm it.',
        'COMPANY_NOT_APPROVED' => 'The customer\'s company isn\'t approved in this store.',
        'EMAIL_NOT_VERIFIED' => 'The customer\'s email isn\'t verified. Place the order anyway.',
        'WAITING_ORDERS' => 'The customer already has as many orders waiting for approval as allowed. Place the order anyway.',
        'needed' => 'Tick this box to place the order.',
    ],
    'terms' => [
        'tick' => 'The customer agreed to the Terms by phone',
        'read' => 'Read the Terms',
        'missing' => 'The store has no published Terms and Conditions, so it takes no orders.',
        'needed' => 'Confirm the customer agreed to the Terms to place the order.',
    ],
    'note' => [
        'label' => 'Note',
        'helper' => 'Why you\'re placing this order for the customer. Kept on the order for the team.',
    ],
    'place' => 'Place Order',
    'placed' => 'Order :number placed for the customer.',
];
