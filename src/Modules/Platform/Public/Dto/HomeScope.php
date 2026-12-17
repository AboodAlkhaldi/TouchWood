<?php

declare(strict_types=1);

namespace Modules\Platform\Public\Dto;

use Carbon\CarbonImmutable;
use DateTimeImmutable;
use DateTimeZone;
use Modules\Platform\Public\Enums\HomeMoney;
use Modules\Platform\Public\Enums\HomePeriod;
use Shared\Domain\ValueObject\StoreId;

/**
 * Which stores a home card speaks for (platform.md §2.6), the store chosen on Home or every store - the admin
 * home's store switcher (frontend.md §2.2) - and **over which period** (dashboard.md §3.3, §6.1): the period
 * chosen on Home, read up to the moment the page asked (`at`), so every card of one page reads the same now - and **whose
 * money** (changes-2026-12.md §3.8 #3; dashboard.md §11): All, Site or Dealerships, All unless the home offers the choice.
 */
final readonly class HomeScope
{
    private function __construct(
        private ?StoreId $store,
        public HomePeriod $period,
        public DateTimeImmutable $at,
        public HomeMoney $money = HomeMoney::All,
    ) {}

    public static function store(StoreId $store, HomePeriod $period = HomePeriod::OPENS_ON, ?DateTimeImmutable $at = null, HomeMoney $money = HomeMoney::All): self
    {
        return new self($store, $period, $at ?? CarbonImmutable::now(), $money);
    }

    public static function allStores(HomePeriod $period = HomePeriod::OPENS_ON, ?DateTimeImmutable $at = null, HomeMoney $money = HomeMoney::All): self
    {
        return new self(null, $period, $at ?? CarbonImmutable::now(), $money);
    }

    /** The same scope, reading another's money. */
    public function withMoney(HomeMoney $money): self
    {
        return new self($this->store, $this->period, $this->at, $money);
    }

    public function isAllStores(): bool
    {
        return $this->store === null;
    }

    /**
     * @return list<StoreId>|null the one store, or null for every store
     */
    public function stores(): ?array
    {
        return $this->store === null ? null : [$this->store];
    }

    /** The period and the one before it in a store's clock (its time zone). */
    public function range(string $timezone): HomeRange
    {
        return $this->period->range($this->at, new DateTimeZone($timezone));
    }
}
