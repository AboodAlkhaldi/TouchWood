<?php

declare(strict_types=1);

/*
| Wording approved for now (owner, 2026-10-31; full review at the end) (ops.md §1.1). Every message kind Ops sends (MessageKind), in the
| person's language: the bell's title and line, and the email's subject and lines. Fixed here - there
| is no template editor (owner, round 1 #22). Numbers are written in Latin digits (owner, 2026-10-06).
|
| Placeholders: :name (the person's first name), :store (the store's name), :order (the order number,
| SA-0001), :amount (an amount with its currency), :reason (staff's words), and those named per kind.
| A line under `optional` is added only when its value exists ("No reason, no line").
|
| C18 (security: codes and links) has no bell entry; its words, Access's approved ones, are in
| security.php (ops.md §1.5 C18).
*/
return [
    // Messages to customers (§1.5).
    'test_mark' => 'This is a test order.',
    'order_taken' => [
        'title' => 'Order :order received',
        'line' => 'We received your order and will review it soon.',
        'subject' => 'We received your order :order',
        'lines' => [
            'Hello :name,',
            'Thank you for your order from :store. Its number is :order.',
            'We will let you know as soon as it is approved.',
        ],
        // An order our team placed for the customer (changes-2026-12.md §4.3).
        'placed_by_staff' => 'Our team placed this order for you.',
        'optional' => [
            'paid' => 'Your payment of :amount is received.',
            'address' => "Delivery to:\n:recipient\n:address",
            // A dealership order (changes-2026-12.md §3.4).
            'dealership' => 'Delivered by :dealership',
            'dealership_phones' => 'Dealership\'s phone: :dealership_phones',
            'fee_agreed' => 'Delivery fee: agreed with the dealership.',
            'to_arrange' => 'Delivery to be arranged: our team will contact you.',
        ],
    ],
    'order_approved' => [
        'title' => 'Order :order approved',
        'line' => 'We are preparing your order.',
        'subject' => 'Your order :order is approved',
        'lines' => [
            'Hello :name,',
            'Good news: your order :order is approved, and we\'re preparing it now.',
        ],
    ],
    'order_rejected' => [
        'title' => 'Order :order not accepted',
        'line' => 'We could not accept your order.',
        'subject' => 'Your order :order was not accepted',
        'lines' => [
            'Hello :name,',
            'We are sorry: we could not accept your order :order.',
        ],
        'optional' => [
            'reason' => 'Reason: :reason',
        ],
    ],
    'order_shipped' => [
        'title' => 'Order :order shipped',
        'line' => 'Your order is on its way with :carrier.',
        'subject' => 'Your order :order is on its way',
        'lines' => [
            'Hello :name,',
            'Great news: your order :order is on its way with :carrier.',
        ],
        // When the order names no carrier.
        'without_carrier' => [
            'line' => 'Your order is on its way.',
            'lines' => [
                'Hello :name,',
                'Great news: your order :order is on its way.',
            ],
        ],
        // When it is handed to a dealership (changes-2026-12.md §3.7).
        'with_dealership' => [
            'title' => 'Order :order is with the dealership',
            'subject' => 'Your order :order is with :dealership',
            'line' => 'Your order is with :dealership, who will deliver it.',
            'lines' => [
                'Hello :name,',
                'Great news: your order :order is with :dealership, who will deliver it to you.',
            ],
        ],
        'optional' => [
            'dealership_phones' => 'Dealership\'s phone: :dealership_phones',
            'tracking_number' => 'Tracking number: :tracking_number',
            'track' => 'Track your order',
        ],
    ],
    'order_delivered' => [
        'title' => 'Order :order delivered',
        'line' => 'You can ask for a return within :days.',
        'subject' => 'Your order :order is delivered',
        'lines' => [
            'Hello :name,',
            'Your order :order has been delivered. We hope you enjoy it.',
            'You can ask for a return within :days of delivery.',
        ],
    ],
    'order_cancelled' => [
        'title' => 'Order :order cancelled',
        'line' => 'Your order is cancelled.',
        'subject' => 'Your order :order is cancelled',
        'lines' => [
            'Hello :name,',
            'Your order :order is cancelled.',
        ],
    ],
    'order_changed' => [
        'title' => 'Order :order changed',
        'line' => 'Your order was updated. The new total is :amount.',
        'subject' => 'Your order :order was changed',
        'lines' => [
            'Hello :name,',
            'We changed your order :order. Its new items and total are below.',
            'New total: :amount',
        ],
    ],
    'order_came_back' => [
        'title' => 'Order :order came back',
        'line' => 'Your order could not be delivered and came back to us.',
        'subject' => 'Your order :order came back to us',
        'lines' => [
            'Hello :name,',
            'Your order :order could not be delivered and came back to us.',
            'If you\'d still like it, contact us and we\'ll help.',
        ],
    ],
    'return_accepted' => [
        'title' => 'Return for order :order accepted',
        'line' => 'Your return request is accepted.',
        'subject' => 'Your return for order :order is accepted',
        'lines' => [
            'Hello :name,',
            'Good news: your return request for order :order is accepted. We\'ll tell you the next steps.',
        ],
    ],
    'return_refused' => [
        'title' => 'Return for order :order not accepted',
        'line' => 'Your return request was not accepted.',
        'subject' => 'Your return for order :order was not accepted',
        'lines' => [
            'Hello :name,',
            'We\'re sorry, but we couldn\'t accept your return request for order :order.',
        ],
        'optional' => [
            'reason' => 'Reason: :reason',
        ],
    ],
    'return_received' => [
        'title' => 'Return for order :order received',
        'line' => 'We received the items you sent back.',
        'subject' => 'We received your return for order :order',
        'lines' => [
            'Hello :name,',
            'We received the items you sent back from order :order. We are checking them now.',
        ],
    ],
    'return_completed' => [
        'title' => 'Return for order :order completed',
        'line' => 'A refund of :amount is owed to you.',
        'subject' => 'Your return for order :order is completed',
        'lines' => [
            'Hello :name,',
            'Your return for order :order is completed. A refund of :amount is owed to you.',
            'We will tell you when the money is sent.',
        ],
    ],
    'refund_sent' => [
        'title' => 'Refund sent for order :order',
        'line' => 'We sent you :amount by :way.',
        'subject' => 'Your refund for order :order is sent',
        'lines' => [
            'Hello :name,',
            'We sent you a refund of :amount for order :order, by :way.',
        ],
        'ways' => [
            'BANK_TRANSFER' => 'bank transfer',
            'ONLINE' => 'online payment',
            'OTHER' => 'another method',
        ],
    ],
    'payment_received' => [
        'title' => 'Payment received for order :order',
        'line' => 'We received :amount.',
        'subject' => 'We received your payment for order :order',
        'lines' => [
            'Hello :name,',
            'We received your payment of :amount for order :order. Thank you.',
        ],
    ],
    'pay_remaining' => [
        'title' => 'Pay the rest of order :order',
        'line' => ':amount is left to pay. The link works for 60 minutes.',
        'subject' => 'Pay the remaining amount of order :order',
        'lines' => [
            'Hello :name,',
            ':amount is left to pay for order :order.',
            'The payment link below works for 60 minutes.',
        ],
        'action' => 'Pay now',
    ],
    'points_earned' => [
        'title' => 'You earned :points points',
        'line' => 'Points for order :order are in your account.',
        'subject' => 'You earned :points points',
        'lines' => [
            'Hello :name,',
            'Nice! You earned :points points for order :order. Use them on your next order.',
        ],
    ],
    'points_changed_by_hand' => [
        'title' => 'Your points changed',
        'line' => 'Your points balance changed by :points.',
        'subject' => 'Your points balance changed',
        'lines' => [
            'Hello :name,',
            'Our team changed your points balance by :points.',
        ],
        'optional' => [
            'reason' => 'Reason: :reason',
        ],
    ],
    'points_expiring' => [
        'title' => ':points points expire on :date',
        'line' => 'Use them before they expire.',
        'subject' => 'Your points expire on :date',
        'lines' => [
            'Hello :name,',
            'Don\'t let them go to waste: :points of your points expire on :date. Use them on an order before then.',
        ],
    ],
    'coupon_assigned' => [
        'title' => 'A coupon for you',
        'line' => 'Use the code :code at checkout.',
        'subject' => 'A coupon for you from :store',
        'lines' => [
            'Hello :name,',
            'A little something for you: a new coupon! Use :code at checkout.',
        ],
    ],
    'question_answered' => [
        'title' => 'Your question is answered',
        'line' => 'We answered your question about :product.',
        'subject' => 'Your question about :product is answered',
        'lines' => [
            'Hello :name,',
            'We answered your question about :product.',
        ],
    ],
    'review_not_published' => [
        'title' => 'Your review is not published',
        'line' => 'We\'re sorry, but your review of :product wasn\'t published.',
        'subject' => 'Your review of :product is not published',
        'lines' => [
            'Hello :name,',
            'We\'re sorry, but your review of :product wasn\'t published.',
            'Reason: :reason',
        ],
    ],
    'question_not_published' => [
        'title' => 'Your question is not published',
        'line' => 'We\'re sorry, but your question about :product wasn\'t published.',
        'subject' => 'Your question about :product is not published',
        'lines' => [
            'Hello :name,',
            'We\'re sorry, but your question about :product wasn\'t published.',
            'Reason: :reason',
        ],
    ],

    // Alerts to staff (§1.6). An alert links to its page and never copies details that may change.
    'new_order' => [
        'title' => 'New order :order',
        'line' => 'A new order was placed in :store.',
        'subject' => 'New order :order in :store',
        'lines' => [
            'Hello :name,',
            'A new order, :order, was placed in :store.',
        ],
    ],
    'company_application' => [
        'title' => 'New company application',
        'line' => 'A company applied in :store.',
        'subject' => 'New company application in :store',
        'lines' => [
            'Hello :name,',
            'A company sent an application in :store. It is waiting for review.',
        ],
    ],
    'low_stock' => [
        'title' => 'Low stock in :store',
        'line' => ':low sizes are low and :out ran out.',
        'subject' => 'Low stock in :store',
        'lines' => [
            'Hello :name,',
            'At the last count in :store, :low sizes became low and :out ran out.',
        ],
    ],
    'sync_problems' => [
        'title' => 'Sync problems in :store',
        'line' => 'The last read left problems to check.',
        'subject' => 'Sync problems in :store',
        'lines' => [
            'Hello :name,',
            'The last read from the store system of :store left problems to check in the Sync report.',
        ],
    ],
    'gateway_key_expiring' => [
        'title' => 'The :mode payment key expires in :days',
        'line' => 'Renew the :mode payment key of :store before :date.',
        'subject' => 'The :mode payment key of :store expires on :date',
        // Which key, never that payments stop: a key of the mode not in use stops nothing (2026-11-01).
        'lines' => [
            'Hello :name,',
            'The :mode payment gateway key of :store expires on :date, in :days.',
            'Renew it before then.',
        ],
        'sms' => 'TouchWood: the :mode payment key of :store expires on :date. Renew it today.',
    ],
    'gateway_key_rejected' => [
        'title' => 'Payment key refused',
        'line' => 'The payment gateway refused the :mode key of :store.',
        'subject' => 'The :mode payment key of :store was refused',
        // Which key, never that payments stopped: a refused key of the mode not in use stops nothing (2026-11-01).
        'lines' => [
            'Hello :name,',
            'The payment gateway refused the :mode key of :store. Replace it with a new key.',
        ],
        'sms' => 'TouchWood: the payment gateway refused the :mode key of :store. Replace it now.',
    ],
    'transfer_overdue' => [
        'title' => 'Transfer to check for order :order',
        'line' => 'A bank transfer has waited :hours for a check.',
        'subject' => 'A bank transfer waits for a check: order :order',
        'lines' => [
            'Hello :name,',
            'The bank transfer receipt of order :order in :store has waited :hours for a check.',
        ],
    ],
    'payment_not_accepted' => [
        'title' => 'Payment not accepted in :store',
        'line' => 'A payment was not accepted. A refund is owed.',
        'subject' => 'A payment was not accepted in :store',
        'lines' => [
            'Hello :name,',
            'A payment in :store was not accepted, and a refund is owed to the customer.',
        ],
    ],
    'late_payment_refund_due' => [
        'title' => 'Late payment in :store, refund owed',
        'line' => 'A payment succeeded after its time ran out, so no order was made. Refund it by hand in MyFatoorah, or contact the customer.',
        'subject' => 'A payment succeeded too late in :store',
        'lines' => [
            'Hello :name,',
            'A payment in :store succeeded after its time ran out, so no order was made and a refund is owed.',
            'Refund it by hand in MyFatoorah, or contact the customer.',
        ],
    ],
    'campaign_expiring' => [
        'title' => 'Campaign ending soon',
        'line' => 'The :campaign campaign in :store ends on :date.',
        'subject' => 'The :campaign campaign in :store ends on :date',
        'lines' => [
            'Hello :name,',
            'The :campaign campaign in :store ends on :date.',
        ],
    ],
    'return_requested' => [
        'title' => 'Return asked for order :order',
        'line' => 'A customer asked for a return in :store.',
        'subject' => 'Return asked for order :order',
        'lines' => [
            'Hello :name,',
            'A customer asked for a return of order :order in :store. It waits under Returns.',
        ],
    ],
    // S10, S10b, the bell alone (ops.md §1.6): no subject or lines, for they have no email. One failure may be one bad address or
    // number, so they announce no outage and name no cause, no one and nothing of the message.
    'security_email_failed' => [
        'title' => 'A security email could not be sent',
        'line' => 'If this repeats, check the email settings and the log.',
    ],
    'security_sms_failed' => [
        'title' => 'A security code could not be sent by WhatsApp',
        'line' => 'If this repeats, check the WhatsApp settings and the log.',
    ],
    // S10c, the bell alone (ops.md §1.6; owner, Content round 3 #20): Brevo refused a queued email for everybody, a key, the
    // credit, the sender or any other refusal in its JSON, so the log gives the reason. It names no one and nothing of the
    // email. Wording approved for now (full review at the end).
    'queued_email_refused' => [
        'title' => 'Queued emails are waiting',
        'line' => 'The email provider refused to send them. They are tried again for up to a day: see the log for the reason, and check the email key, credit and sender.',
    ],
    // S11 (§1.6; changes-2026-12.md §3.5 #5, P12): a dealership's email could not be sent. Bell and email by the Dealership
    // Emails topic's switches; the order's page in the panel.
    'dealership_email_failed' => [
        'title' => 'Dealership email failed: order :order',
        'line' => 'The email to :dealership about order :order could not be sent. Send them the order\'s PDF by hand.',
        'subject' => 'Dealership email failed: order :order',
        'lines' => [
            'Hello :name,',
            'The email to the dealership :dealership about order :order in :store could not be sent.',
            'Open the order, download its PDF and send it to the dealership by hand.',
        ],
    ],

    // Steps 5 and 6: the button that opens a message's page, and the order's items and totals in its
    // two emails (C1, C6b).
    'open' => 'View details',
    // Wording approved for now (owner, 2026-11-01; full review at the end).
    'key_modes' => [
        'TEST' => 'test',
        'LIVE' => 'live',
    ],
    'day_count' => '{0} 0 days|{1} 1 day|[2,*] :count days',
    'hour_count' => '{1} 1 hour|[2,*] :count hours',
    'summary' => [
        'gift' => 'Free gift',
        // A line's unit of sale, as ordered (shop-design.md §10.7).
        'unit' => ['PIECE' => 'per piece', 'SET' => 'per set', 'PAIR' => 'per pair', 'METRE' => 'per metre', 'CARTON' => 'per carton', 'BOX' => 'per box'],
        'subtotal' => 'Subtotal',
        'coupon' => 'Coupon',
        'points' => 'Points',
        'shipping' => 'Shipping',
        'vat' => 'VAT',
        'total' => 'Total',
        'way_to_pay' => 'Payment',
        'ways' => [
            'ONLINE' => 'Paid online',
            'BANK_TRANSFER' => 'Bank transfer',
            'STAFF_CONTACT' => 'Our team arranges payment with you',
        ],
    ],
    // Emails to a store's dealership (§1.12; changes-2026-12.md §3.5, owner 2026-12-17), in the dealership's language, to its
    // order emails: no bell, so no title or line. :name is the dealership's name. A line under `optional` only when its value
    // exists.
    'dealership_new_order' => [
        'subject' => 'New order :order to deliver - :store',
        'lines' => [
            'Hello :name,',
            'Order :order of :store is yours to deliver: this email is the go-ahead. The order\'s PDF is attached.',
        ],
        'optional' => [
            'placed' => 'Placed on: :placed',
            'way' => 'Way to pay: :way',
            'payment' => 'Payment status: :payment',
            'due' => 'Still to be paid: :due',
            'money_to' => 'The order\'s money goes to: :money_to',
            'customer' => 'Customer: :customer',
            'phone' => 'Phone: :phone',
            'email' => 'Email: :email',
            'address' => "Deliver to:\n:address",
            'fee_agreed' => 'Delivery fee: agreed between you and the customer, outside this order\'s total.',
            'fee_pending' => 'Delivery fee: still to be set by :store.',
        ],
    ],
    'dealership_cancelled' => [
        'subject' => 'Cancelled, do not deliver: order :order - :store',
        'lines' => [
            'Hello :name,',
            'Order :order of :store is cancelled. Do not deliver it, and disregard any earlier email about it.',
        ],
    ],
    'dealership_changed' => [
        'subject' => 'Order :order changed - :store',
        'lines' => [
            'Hello :name,',
            'Order :order of :store was changed. Deliver it as listed below: its new items and total replace those of the earlier email.',
        ],
        'optional' => [
            'address' => "Deliver to:\n:address",
            'fee_agreed' => 'Delivery fee: agreed between you and the customer, outside this order\'s total.',
            'fee_pending' => 'Delivery fee: still to be set by :store.',
        ],
    ],
    // What the dealership's emails share: the way to pay, the payment status, who receives the money, the map button, and
    // the delivery row of the list.
    'dealership' => [
        'ways' => [
            'ONLINE' => 'Paid online',
            'BANK_TRANSFER' => 'Bank transfer',
            'STAFF_CONTACT' => 'Staff contact, arranged with the customer',
        ],
        'payment' => [
            'NOTHING_DUE' => 'Nothing due',
            'UNPAID' => 'Not paid',
            'PARTLY_PAID' => 'Partly paid',
            'PAID' => 'Paid',
            'REFUND_DUE' => 'Paid, more than due',
            'REFUNDED' => 'Refunded',
        ],
        'money_to' => [
            'STORE' => ':store, not the dealership',
            'DEALERSHIP' => 'you, the dealership',
        ],
        'map' => 'Open the location on Google Maps',
        'delivery' => 'Delivery',
        'fee_agreed_short' => 'Agreed with the dealership',
        'fee_pending_short' => 'To be set',
    ],

    // Step 7 (§1.7-§1.9), approved for now (owner, 2026-10-31; full review at the end): the frame around what staff write, the
    // unsubscribe line, and the newsletter's confirmation. :title and :line are the staff's own words.
    'offer_notice' => [
        'title' => ':title',
        'line' => ':line',
        'subject' => ':title',
        'lines' => [
            'Hello :name,',
            ':line',
        ],
        'action' => 'See the offer',
    ],
    'staff_message' => [
        'title' => ':title',
        'line' => ':line',
        'subject' => ':title',
        'lines' => [
            'Hello :name,',
            ':line',
        ],
    ],
    'newsletter_confirmation' => [
        'subject' => 'Confirm your subscription to :store news',
        'lines' => [
            'Hello,',
            'Confirm that you want to receive offers and news from :store by email.',
            'If you did not ask for this, ignore this email and nothing will be sent to you.',
        ],
        'action' => 'Confirm my subscription',
        // Once confirmed, the guest may leave at any time (§3).
        'leave' => [
            'text' => 'Changed your mind later? You can leave the list at any time.',
            'action' => 'Unsubscribe',
        ],
    ],
    // Every marketing email ends with this line and its link (§1.3).
    'unsubscribe' => [
        'text' => 'You get this email because you agreed to receive offers and news from :store.',
        'action' => 'Unsubscribe',
    ],
];
