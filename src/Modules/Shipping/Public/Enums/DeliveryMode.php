<?php

declare(strict_types=1);

namespace Modules\Shipping\Public\Enums;

/**
 * How a store delivers (changes-2026-12.md §3.2; shipping.md §1.8): by its carriers, or by its dealerships, which then
 * replace the carriers at checkout - the carriers keep their data, unused. A store starts on carriers.
 */
enum DeliveryMode: string
{
    case Carriers = 'CARRIERS';
    case Dealerships = 'DEALERSHIPS';
}
