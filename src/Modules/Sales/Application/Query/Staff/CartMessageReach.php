<?php

declare(strict_types=1);

namespace Modules\Sales\Application\Query\Staff;

use Shared\Application\Authorizer;
use Shared\Domain\ValueObject\StoreId;

/**
 * Whether the reader may write to a customer from a cart (changes-2026-12.md §4.2): Message is offered only to a
 * holder of Ops's `ops.message.send_one` in the cart's store — a literal, since Ops depends on Sales (a constant
 * from Ops would close a loop); a test ties it to `OpsPermissions::MESSAGE_SEND_ONE`. Offering is not allowing:
 * Ops's composer asks again.
 */
final readonly class CartMessageReach
{
    public const string MESSAGE_ONE = 'ops.message.send_one';

    public function __construct(
        private Authorizer $authorizer,
    ) {}

    public function in(string $storeId): bool
    {
        $stores = $this->authorizer->storesWith(self::MESSAGE_ONE);

        return $stores === null || in_array($storeId, array_map(static fn (StoreId $held): string => $held->value, $stores), true);
    }
}
