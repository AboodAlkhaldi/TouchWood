<?php

declare(strict_types=1);

namespace Modules\Sales\Public\Enums;

/**
 * **Whose money a report reads** (changes-2026-12.md §3.8, owner 2026-12-17, R5-1 (a)): every order (`All`, what the
 * reads always read), the orders whose money comes to us (`Site`: `money_to = STORE`), or those whose money the
 * customer pays a dealership (`Dealerships`: `money_to = DEALERSHIP`). Site and Dealerships add up to All, figure by
 * figure. A store delivering by carriers has only Site orders.
 */
enum MoneyScope: string
{
    case All = 'all';
    case Site = 'site';
    case Dealerships = 'dealerships';

    /** The `money_to` the scope keeps; null for every order. */
    public function moneyTo(): ?string
    {
        return match ($this) {
            self::All => null,
            self::Site => 'STORE',
            self::Dealerships => 'DEALERSHIP',
        };
    }
}
