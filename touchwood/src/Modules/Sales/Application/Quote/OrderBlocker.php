<?php

declare(strict_types=1);

namespace Modules\Sales\Application\Quote;

/**
 * What stops a customer's order (changes-2026-12.md §4.1), as staff placing one for them see it (§4.3, owner 2026-12-17,
 * Q35): **staff may pass** the email not verified and the waiting-orders limit, each by its own tick naming it (P28) - the
 * terms are always confirmed by a tick of their own; **never** the phone (it follows the temporary switch
 * `ACCESS_PHONE_WITHOUT_CODE`), a store that is off, a blocked, deleting or anonymized account, an unapproved company.
 * Stock and prices are the quote's to refuse, never passed either.
 */
enum OrderBlocker: string
{
    case StoreOff = 'STORE_OFF';
    case AccountBlocked = 'ACCOUNT_BLOCKED';
    case AccountDeleting = 'ACCOUNT_DELETING';
    case AccountAnonymized = 'ACCOUNT_ANONYMIZED';
    case PhoneNotAccepted = 'PHONE_NOT_ACCEPTED';
    case CompanyNotApproved = 'COMPANY_NOT_APPROVED';
    case EmailNotVerified = 'EMAIL_NOT_VERIFIED';
    case WaitingOrders = 'WAITING_ORDERS';

    /** Whether staff may pass it with its tick. */
    public function passable(): bool
    {
        return $this === self::EmailNotVerified || $this === self::WaitingOrders;
    }
}
