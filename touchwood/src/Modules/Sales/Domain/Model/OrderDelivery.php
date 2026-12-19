<?php

declare(strict_types=1);

namespace Modules\Sales\Domain\Model;

/**
 * How an order is delivered and who receives its money (changes-2026-12.md §3.4, §3.6; picks P13, P25), fixed when it is
 * placed: by the store's carriers, or by a dealership of the store - the one serving the address's area, its names and
 * phones as they were, its fee left to it (`feeAgreed`: outside the order, nothing in the total) - or by none yet
 * ("Delivery to be arranged": staff assign one). `moneyTo`: `STORE`, or `DEALERSHIP` when "Dealership orders: staff
 * contact only" was On.
 */
final readonly class OrderDelivery
{
    public const string CARRIERS = 'CARRIERS';

    public const string DEALERSHIPS = 'DEALERSHIPS';

    public const string TO_STORE = 'STORE';

    public const string TO_DEALERSHIP = 'DEALERSHIP';

    /**
     * @param  list<string>  $phones  E.164
     */
    public function __construct(
        public string $mode = self::CARRIERS,
        public ?string $partnerId = null,
        public ?string $nameAr = null,
        public ?string $nameEn = null,
        public array $phones = [],
        public bool $feeAgreed = false,
        public string $moneyTo = self::TO_STORE,
    ) {}

    public static function byCarriers(): self
    {
        return new self;
    }

    public function byDealership(): bool
    {
        return $this->mode === self::DEALERSHIPS;
    }
}
