<?php

declare(strict_types=1);

namespace Modules\Sales\Public\Enums;

/**
 * The one status a customer sees of their order (sales.md §1.4; handoff §12.3): New · Processing · Shipped ·
 * Delivered · Cancelled · Refunded — worked out from the four machines staff see. A dealership order handed to its
 * dealership reads "With the dealership" where a carrier order reads Shipped (changes-2026-12.md §3.7, P14).
 */
enum CustomerOrderStatus: string
{
    case New = 'NEW';
    case Processing = 'PROCESSING';
    case Shipped = 'SHIPPED';
    case WithDealership = 'WITH_DEALERSHIP';
    case Delivered = 'DELIVERED';
    case Cancelled = 'CANCELLED';
    case Refunded = 'REFUNDED';
}
