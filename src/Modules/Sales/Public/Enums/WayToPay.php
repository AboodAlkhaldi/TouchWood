<?php

declare(strict_types=1);

namespace Modules\Sales\Public\Enums;

/**
 * How an order is paid (sales.md §1.9): online through Payments, by bank transfer to the store's account, or
 * "staff will contact you" - each offered to individuals and companies by the store's switches (changes-2026-12.md
 * §1, sales.md §9.12). No cash on delivery in any store.
 */
enum WayToPay: string
{
    case Online = 'ONLINE';
    case BankTransfer = 'BANK_TRANSFER';
    case StaffContact = 'STAFF_CONTACT';
}
