<?php

declare(strict_types=1);

namespace Modules\Sales\Application\Query;

use Modules\Sales\Domain\Model\OrderDelivery;

/**
 * An order's delivery as its pages, its PDF and its messages show it (changes-2026-12.md §3.4, §3.6, §3.7): by carriers or
 * by a dealership - the dealership's names and phones as snapshotted, or none yet ("Delivery to be arranged") - whether its
 * fee is left to the dealership ("agreed"), and who receives its money.
 */
final readonly class OrderDeliveryView
{
    /**
     * @param  list<string>  $phones
     */
    public function __construct(
        public bool $byDealership,
        public ?string $partnerId,
        public ?string $nameAr,
        public ?string $nameEn,
        public array $phones,
        public bool $feeAgreed,
        /** `STORE` or `DEALERSHIP`. */
        public string $moneyTo,
    ) {}

    /** @param  array<string, mixed>  $order  a `sales.orders` row */
    public static function of(array $order): self
    {
        $text = static fn (string $column): ?string => ($order[$column] ?? null) === null ? null : (string) $order[$column];
        $phones = $text('dealership_phones');
        /** @var list<string> $list */
        $list = $phones === null ? [] : json_decode($phones, true, 512, JSON_THROW_ON_ERROR);

        return new self(
            ($order['delivery_mode'] ?? OrderDelivery::CARRIERS) === OrderDelivery::DEALERSHIPS,
            $text('dealership_partner_id'), $text('dealership_name_ar'), $text('dealership_name_en'), $list,
            (bool) ($order['dealership_fee_agreed'] ?? false), $text('money_to') ?? OrderDelivery::TO_STORE,
        );
    }

    /** A dealership order with no dealership yet: "Delivery to be arranged" (§3.4 #4). */
    public function toArrange(): bool
    {
        return $this->byDealership && $this->partnerId === null;
    }

    /** The dealership's name in the language; null with none. */
    public function name(string $locale): ?string
    {
        return $locale === 'en' ? $this->nameEn : $this->nameAr;
    }
}
