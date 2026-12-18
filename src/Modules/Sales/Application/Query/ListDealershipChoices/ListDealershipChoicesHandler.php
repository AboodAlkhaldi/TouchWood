<?php

declare(strict_types=1);

namespace Modules\Sales\Application\Query\ListDealershipChoices;

use Modules\Sales\Application\SalesPermissions;
use Modules\Sales\Domain\Exception\InvalidSalesAttribute;
use Modules\Shipping\Public\Contracts\ShippingApi;
use Modules\Shipping\Public\Dto\DealershipDto;
use Shared\Application\ActorContext;
use Shared\Application\ActorType;
use Shared\Application\Authorizer;
use Shared\Application\PermissionScope;
use Shared\Application\Unauthorized;
use Shared\Domain\ValueObject\StoreId;
use Shared\Infrastructure\Persistence\Ulids;

/**
 * **The store's switched-on dealerships** for Assign Dealership on an order (changes-2026-12.md §3.4 #4, §3.7; P30):
 * Shipping's, by name in the reader's language, for staff who follow that store's orders. Two queries.
 */
final readonly class ListDealershipChoicesHandler
{
    public const string PERMISSION = SalesPermissions::ORDER_FULFIL;

    public function __construct(
        private Authorizer $authorizer,
        private ActorContext $actors,
        private ShippingApi $shipping,
    ) {}

    /**
     * @return list<DealershipDto>
     *
     * @throws Unauthorized|InvalidSalesAttribute
     */
    public function handle(ListDealershipChoices $query): array
    {
        $id = strtolower(trim($query->storeId));
        $store = Ulids::valid($id) ? StoreId::fromString($id) : throw new InvalidSalesAttribute('store', 'a store');

        if ($this->actors->current()->type !== ActorType::Staff) {
            throw new Unauthorized(self::PERMISSION);
        }

        $this->authorizer->authorize(self::PERMISSION, PermissionScope::store($store));

        return $this->shipping->dealerships($store, $query->locale === 'en' ? 'en' : 'ar');
    }
}
