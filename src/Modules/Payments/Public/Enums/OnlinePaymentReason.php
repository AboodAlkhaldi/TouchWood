<?php

declare(strict_types=1);

namespace Modules\Payments\Public\Enums;

/**
 * Why a store takes no online payment now (payments.md §2.1, §1.2): checkout then offers the store's other ways.
 * A company is no longer a reason (changes-2026-12.md §1.2 #5, owner 2026-12-17): its switch decides.
 */
enum OnlinePaymentReason: string
{
    case NoGateway = 'NO_GATEWAY';
    case GatewayOff = 'GATEWAY_OFF';
    case KeyRejected = 'KEY_REJECTED';
}
