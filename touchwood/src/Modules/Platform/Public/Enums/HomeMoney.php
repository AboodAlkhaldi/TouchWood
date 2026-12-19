<?php

declare(strict_types=1);

namespace Modules\Platform\Public\Enums;

/**
 * **Whose money the admin home's figures read** (changes-2026-12.md §3.8 #3, owner 2026-12-17, R5-1 (a); dashboard.md
 * §11): every order, the orders whose money comes to us (Site), or those whose money the customer pays a dealership
 * (Dealerships). The home opens on All, and offers the choice only when its scope holds a store that delivers by
 * dealerships (P15), to everyone who sees the home (P24). The address carries the value (`/admin?money=site`).
 */
enum HomeMoney: string
{
    case All = 'all';
    case Site = 'site';
    case Dealerships = 'dealerships';
}
