<?php

declare(strict_types=1);

namespace Modules\Promotions\Infrastructure\Eloquent;

use Illuminate\Database\ConnectionInterface;
use LogicException;
use Modules\Promotions\Domain\Repository\PromotionsLocks;

/**
 * A transaction-scoped advisory lock per store: released by the commit or the rollback, so no path can
 * forget it, and refused outside a transaction, where it would be released at once and guard nothing.
 */
final readonly class DatabasePromotionsLocks implements PromotionsLocks
{
    public function __construct(
        private ConnectionInterface $db,
    ) {}

    public function lockStore(string $storeId): void
    {
        if ($this->db->transactionLevel() === 0) {
            throw new LogicException("The store's marketing lock is taken inside the change's transaction.");
        }

        $this->db->select('SELECT pg_advisory_xact_lock(hashtextextended(?, 0))', ['promotions:store:'.$storeId], false);
    }
}
