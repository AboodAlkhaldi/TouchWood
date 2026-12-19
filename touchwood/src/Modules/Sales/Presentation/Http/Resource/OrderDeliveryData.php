<?php

declare(strict_types=1);

namespace Modules\Sales\Presentation\Http\Resource;

use Modules\Sales\Application\Query\OrderDeliveryView;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A dealership order's delivery as its pages show it (changes-2026-12.md §3.4, §3.6, §3.7): the dealership's name in the
 * reader's language and its phones - none yet: "Delivery to be arranged" - whether its fee is agreed with it, and who
 * receives the money. Null on a carrier order.
 */
#[TypeScript]
final class OrderDeliveryData extends Data
{
    /**
     * @param  list<string>  $phones
     */
    public function __construct(
        public ?string $partnerId,
        public ?string $dealership,
        public array $phones,
        public bool $feeAgreed,
        /** `STORE` or `DEALERSHIP`. */
        public string $moneyTo,
    ) {}

    public static function of(?OrderDeliveryView $delivery, string $locale): ?self
    {
        return $delivery === null || ! $delivery->byDealership ? null
            : new self($delivery->partnerId, $delivery->name($locale === 'en' ? 'en' : 'ar'), $delivery->phones, $delivery->feeAgreed, $delivery->moneyTo);
    }
}
