<?php

declare(strict_types=1);

namespace Modules\Sales\Public\Contracts;

use InvalidArgumentException;
use Shared\Domain\ValueObject\StoreId;

/**
 * An order's documents for another module (sales.md §2.6; changes-2026-12.md §3.5 #3, §6, pick P11): what Ops attaches to
 * a dealership's email. No permission of its own and no audit: the caller decides who receives it, and records the send.
 */
interface OrderDocuments
{
    /**
     * **The order's PDF** - the same document staff download (§6.2) - in `ar` or `en` (anything else reads as Arabic): the
     * bytes, made now and never stored. The customer's email is on it while the order keeps one (an anonymized customer's
     * is cleared). Null for no such order.
     *
     * @throws InvalidArgumentException for an order of another store than the one named
     */
    public function orderPdf(StoreId $store, string $orderId, string $locale): ?string;
}
