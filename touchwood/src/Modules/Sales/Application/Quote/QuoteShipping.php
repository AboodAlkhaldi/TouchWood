<?php

declare(strict_types=1);

namespace Modules\Sales\Application\Quote;

use Shared\Domain\ValueObject\Money;

/**
 * A quote's shipping (sales.md §1.2 step 9, §9.5 #2; shipping.md §1.2): where the address stands —
 * `SERVED`, `NOT_COVERED` or `OUTSIDE` (`OTHER_STORE` is refused) — and, when served, the carrier picked
 * (the cheapest unless the customer chose another) with its names, the fee the order pays and the rule
 * behind it: the place's price before free shipping, and the free-above amount that applied with which it
 * was (`CARRIER`, `STORE`) — what an edit works the fee out from again (§1.7 step 5). Not served: no
 * carrier, the fee 0 and **to be set** by staff. `carrierChanged`: the carrier asked for no longer
 * serves the place, so the cheapest was picked (gap 6.9). The carriers offered, for the customer's
 * choice, and the place quoted, so placing knows whether the address moved since.
 *
 * **In a dealerships store** (changes-2026-12.md §3.4; owner 2026-12-17): `mode` DEALERSHIPS and no carrier. The dealership
 * serving the address's area (`DEALERSHIP`), with its names and phones, and its fee there - added as a carrier's is - or,
 * with none set, `feeAgreed`: "agreed with the dealership", 0 and outside the order, never "to be set". No dealership
 * serving it (`TO_ARRANGE`): "Delivery to be arranged", the fee to be set and staff's contact alone, as a place no carrier
 * serves; staff assign a dealership on the order.
 */
final readonly class QuoteShipping
{
    public const string SERVED = 'SERVED';

    public const string NOT_COVERED = 'NOT_COVERED';

    public const string OUTSIDE = 'OUTSIDE';

    /** A dealership of the store serves the address's area (changes-2026-12.md §3.4 #1). */
    public const string DEALERSHIP = 'DEALERSHIP';

    /** A dealerships store, and none serves the area: "Delivery to be arranged" (§3.4 #4). */
    public const string TO_ARRANGE = 'TO_ARRANGE';

    public const string CARRIERS = 'CARRIERS';

    public const string DEALERSHIPS = 'DEALERSHIPS';

    /**
     * @param  list<array{carrierId: string, nameAr: string, nameEn: string, logoUrl: ?string, fee: int, freeBecause: ?string}>  $options
     * @param  array{countryCode: string, regionId: ?string, cityId: ?string, districtId: ?string}  $destination
     * @param  array{partnerId: string, nameAr: string, nameEn: string, phones: list<string>, feeAgreed: bool}|null  $dealership
     */
    public function __construct(
        public string $coverage,
        public ?string $carrierId,
        public ?string $carrierAr,
        public ?string $carrierEn,
        public Money $fee,
        public Money $price,
        public ?Money $freeAbove,
        public ?string $freeKind,
        public bool $carrierChanged,
        public array $options,
        public array $destination,
        /** `CARRIERS` or `DEALERSHIPS`: how the store delivered when it was quoted (changes-2026-12.md §3.2). */
        public string $mode = self::CARRIERS,
        /** The dealership serving the area; null by carriers, and when none serves it. */
        public ?array $dealership = null,
    ) {}

    /**
     * No carrier serves the place, or no dealership the area: staff set the fee, and staff are the only way to pay (§9.5 #2;
     * changes-2026-12.md §3.4 #4).
     */
    public function pending(): bool
    {
        return $this->coverage !== self::SERVED && $this->coverage !== self::DEALERSHIP;
    }

    public function byDealership(): bool
    {
        return $this->mode === self::DEALERSHIPS;
    }

    /** The dealership's fee is left to it: "Delivery fee: agreed with the dealership", nothing in the total (§3.4 #3). */
    public function feeAgreed(): bool
    {
        return $this->dealership !== null && $this->dealership['feeAgreed'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'coverage' => $this->coverage,
            'carrierId' => $this->carrierId,
            'carrierAr' => $this->carrierAr,
            'carrierEn' => $this->carrierEn,
            'fee' => $this->fee->minorUnits,
            'price' => $this->price->minorUnits,
            'freeAbove' => $this->freeAbove?->minorUnits,
            'freeKind' => $this->freeKind,
            'carrierChanged' => $this->carrierChanged,
            'options' => $this->options,
            'destination' => $this->destination,
            'mode' => $this->mode,
            'dealership' => $this->dealership,
        ];
    }

    /**
     * @param  array{coverage: string, carrierId: ?string, carrierAr: ?string, carrierEn: ?string, fee: int, price: int, freeAbove: ?int, freeKind: ?string, carrierChanged: bool, options: list<array{carrierId: string, nameAr: string, nameEn: string, logoUrl: ?string, fee: int, freeBecause: ?string}>, destination: array{countryCode: string, regionId: ?string, cityId: ?string, districtId: ?string}, mode?: string, dealership?: array{partnerId: string, nameAr: string, nameEn: string, phones: list<string>, feeAgreed: bool}|null}  $shipping  as `toArray` wrote it
     */
    public static function fromArray(array $shipping, string $currency): self
    {
        return new self(
            $shipping['coverage'],
            $shipping['carrierId'],
            $shipping['carrierAr'],
            $shipping['carrierEn'],
            Money::of($shipping['fee'], $currency),
            Money::of($shipping['price'], $currency),
            $shipping['freeAbove'] === null ? null : Money::of($shipping['freeAbove'], $currency),
            $shipping['freeKind'],
            $shipping['carrierChanged'],
            // In the order written: jsonb keeps an object's keys in an order of its own.
            array_map(static fn (array $option): array => [
                'carrierId' => $option['carrierId'], 'nameAr' => $option['nameAr'], 'nameEn' => $option['nameEn'], 'logoUrl' => $option['logoUrl'],
                'fee' => $option['fee'], 'freeBecause' => $option['freeBecause'],
            ], $shipping['options']),
            [
                'countryCode' => $shipping['destination']['countryCode'], 'regionId' => $shipping['destination']['regionId'],
                'cityId' => $shipping['destination']['cityId'], 'districtId' => $shipping['destination']['districtId'],
            ],
            // A quote from before dealerships: carriers.
            $shipping['mode'] ?? self::CARRIERS,
            ($shipping['dealership'] ?? null) === null ? null : [
                'partnerId' => $shipping['dealership']['partnerId'], 'nameAr' => $shipping['dealership']['nameAr'], 'nameEn' => $shipping['dealership']['nameEn'],
                'phones' => $shipping['dealership']['phones'], 'feeAgreed' => $shipping['dealership']['feeAgreed'],
            ],
        );
    }
}
