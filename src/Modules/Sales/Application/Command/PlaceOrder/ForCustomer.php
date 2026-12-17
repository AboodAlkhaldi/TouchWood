<?php

declare(strict_types=1);

namespace Modules\Sales\Application\Command\PlaceOrder;

/**
 * A staff member placing the quote they built for a customer (changes-2026-12.md §4.3, owner 2026-12-17): their note,
 * required, 1-500 characters (Q37 (a), P27), and the ticks passing the customer's blockers staff may pass, each by its own
 * tick naming it (Q35, P28) - a tick for a blocker the customer does not have changes nothing. The terms' tick is
 * `PlaceOrder::$agreedToTerms`, read here as "The customer agreed to the Terms by phone".
 */
final readonly class ForCustomer
{
    public function __construct(
        public string $note,
        /** "The customer's email is not verified: place anyway". */
        public bool $passEmail = false,
        /** "The customer has as many orders waiting as allowed: place anyway". */
        public bool $passWaiting = false,
        /** The customer the staff member's page is for: a quote of another customer is `QuoteNotFound`. */
        public ?string $customerId = null,
    ) {}
}
