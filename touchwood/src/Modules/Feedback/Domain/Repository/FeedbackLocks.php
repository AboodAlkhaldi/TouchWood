<?php

declare(strict_types=1);

namespace Modules\Feedback\Domain\Repository;

use Shared\Domain\ValueObject\StoreId;

/**
 * Feedback has no customer or store row of its own to lock (answer 20): each of these is a lock on a
 * name, taken inside the caller's transaction and held until it ends.
 */
interface FeedbackLocks
{
    /** A customer's questions: two asked at once cannot both pass the count of those waiting. */
    public function lockQuestionsOf(string $customerId): void;

    /** A customer's wishlist: two saved at once cannot both pass its size, and a clear waits for a save. */
    public function lockWishlistOf(string $customerId): void;

    /** A customer's review of a product: writing it and settling a return never miss each other (§1.1). */
    public function lockReviewOf(string $customerId, string $productId): void;

    /** A store's ratings switch: two pushes to Catalog each send the value read after the other's. */
    public function lockRatingsSwitchOf(StoreId $store): void;
}
