<?php

declare(strict_types=1);

// Customers' carts, read only (changes-2026-12.md §4.2): the panel's Carts and the Cart section of a customer's page.
return [
    'title' => 'Carts',
    'subtitle' => 'What signed-in customers have in their carts in this store, at today\'s prices',
    'empty' => 'No customer has anything in a cart in this store.',
    'column' => [
        'customer' => 'Customer',
        'items' => 'Items',
        'value' => 'Value before VAT',
        'updated' => 'Last change',
        'actions' => 'Actions',
    ],
    'items' => ':lines lines · :pieces pieces',
    'account' => [
        'INDIVIDUAL' => 'Individual',
        'COMPANY' => 'Company',
    ],
    'mode' => [
        'RETAIL' => 'Retail',
        'WHOLESALE' => 'Wholesale',
    ],
    'actions' => [
        'open' => 'Open customer',
        'message' => 'Message',
        'call' => 'Call',
        'whatsapp' => 'WhatsApp',
        'place' => 'Place an order',
    ],
    'section' => [
        'title' => 'Cart',
        'none' => 'Nothing in a cart in your stores.',
        'value' => 'Value before VAT',
        'updated' => 'Last change',
        'product' => 'Product',
        'code' => 'Code',
        'mode' => 'Sold as',
        'quantity' => 'Quantity',
        'price' => 'Price',
        'unpriced' => 'No price now',
    ],
];
