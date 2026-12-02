<?php

declare(strict_types=1);

namespace Modules\Feedback\Infrastructure\Eloquent;

use Illuminate\Database\ConnectionInterface;
use Modules\Feedback\Domain\Repository\FeedbackLocks;
use Shared\Domain\ValueObject\StoreId;

/**
 * Transaction-scoped advisory locks, released by the commit or the rollback.
 */
final readonly class DatabaseFeedbackLocks implements FeedbackLocks
{
    public function __construct(
        private ConnectionInterface $db,
    ) {}

    public function lockQuestionsOf(string $customerId): void
    {
        $this->lock("feedback:questions:{$customerId}");
    }

    public function lockWishlistOf(string $customerId): void
    {
        $this->lock("feedback:wishlist:{$customerId}");
    }

    public function lockReviewOf(string $customerId, string $productId): void
    {
        $this->lock("feedback:review:{$customerId}:{$productId}");
    }

    public function lockRatingsSwitchOf(StoreId $store): void
    {
        $this->lock('feedback:ratings-switch:'.$store->value);
    }

    private function lock(string $key): void
    {
        $this->db->select('SELECT pg_advisory_xact_lock(hashtextextended(?, 0))', [$key], false);
    }
}
