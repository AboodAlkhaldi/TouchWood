<?php

declare(strict_types=1);

namespace Modules\Shipping\Application\Dealership;

use Closure;
use Illuminate\Database\ConnectionInterface;
use Modules\Platform\Public\Contracts\PlatformApi;
use Modules\Platform\Public\Dto\AuditEntryDto;
use Modules\Platform\Public\Dto\StoreDto;
use Modules\Shipping\Domain\Exception\InvalidShippingInput;
use Modules\Shipping\Domain\Repository\DealershipRepository;
use Shared\Application\ActorContext;
use Shared\Application\ActorType;
use Shared\Application\Authorizer;
use Shared\Application\PermissionScope;
use Shared\Application\Unauthorized;
use Shared\Domain\ValueObject\StoreId;
use Shared\Infrastructure\Persistence\Ulids;

/**
 * A change to one store's delivery mode or dealerships (changes-2026-12.md §3.2, §3.3): staff holding the permission in
 * that store; then the store's dealerships' lock, the change and its audit in one transaction.
 */
final readonly class DealershipChange
{
    public function __construct(
        private Authorizer $authorizer,
        private ActorContext $actors,
        private PlatformApi $platform,
        private DealershipRepository $dealerships,
        private ConnectionInterface $db,
    ) {}

    /**
     * @return StoreDto the store, once the person acting may do this there
     *
     * @throws Unauthorized|InvalidShippingInput
     */
    public function authorize(string $permission, string $storeId): StoreDto
    {
        $id = strtolower(trim($storeId));

        if (! Ulids::valid($id)) {
            throw new InvalidShippingInput('store', 'a store');
        }

        $store = StoreId::fromString($id);
        $this->authorizer->authorize($permission, PermissionScope::store($store));

        if ($this->actors->current()->type !== ActorType::Staff) {
            throw new Unauthorized($permission);
        }

        return $this->platform->store($store) ?? throw new InvalidShippingInput('store', 'a store');
    }

    /** The staff member acting, for `updated_by`. */
    public function staffId(): ?string
    {
        $actor = $this->actors->current();

        return $actor->type === ActorType::Staff ? $actor->id : null;
    }

    /**
     * @template T
     *
     * @param  Closure(): array{T, list<AuditEntryDto>}  $work
     * @return T
     */
    public function run(string $storeId, Closure $work): mixed
    {
        return $this->db->transaction(function () use ($storeId, $work): mixed {
            $this->dealerships->lockStore($storeId);
            [$result, $entries] = $work();

            foreach ($entries as $entry) {
                $this->platform->recordAudit($entry);
            }

            return $result;
        }, 3);
    }
}
