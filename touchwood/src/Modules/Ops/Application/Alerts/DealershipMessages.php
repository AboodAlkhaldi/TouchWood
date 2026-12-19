<?php

declare(strict_types=1);

namespace Modules\Ops\Application\Alerts;

use Modules\Ops\Public\Enums\MessageKind;
use Modules\Platform\Public\Contracts\PlatformApi;
use Modules\Shipping\Public\Contracts\ShippingApi;
use Shared\Domain\ValueObject\StoreId;

/**
 * Tells a store's dealership about an order of its (ops.md §1.12, D1-D3; changes-2026-12.md §3.5): one email to each of
 * its order emails (1 to 3, Shipping's), in the dealership's own language (Arabic or English), queued. **No bell**: the
 * dealership is an outside address, never a person of the site, and the customer's bell never shows it. **No copy to the
 * store's admin** (Q30 (a)): they have S1.
 *
 * The dealership is read through `ShippingApi::dealership`, switched on or off: a dealership switched off since still hears
 * that an order is cancelled; one gone from Shipping cannot, so its "do not deliver" raises S11 instead. Nothing is queued
 * when there is nothing to tell (MessageWriter: the order gone, ended or given to another dealership since), and the new
 * order goes once per order and dealership while it stands (DealershipGoAheads).
 */
final readonly class DealershipMessages
{
    public function __construct(
        private PlatformApi $platform,
        private ShippingApi $shipping,
        private MessageWriter $writer,
        private EventDeliveries $deliveries,
        private DealershipGoAheads $goAheads,
        private DealershipEmailAlarm $alarm,
    ) {}

    public function tell(EventMessage $message): void
    {
        if (! $message->kind->isForDealership()) {
            return;
        }

        $orderId = $message->string('orderId');
        $partnerId = $message->string('partnerId');
        $store = $this->platform->store(StoreId::fromString($message->storeId));
        $dealership = $store === null ? null : $this->shipping->dealership($store->storeId(), $partnerId);
        $cancelled = $message->kind === MessageKind::DealershipCancelled;

        // "Do not deliver" releases the go-ahead: an order given back to this dealership later tells it again.
        if ($cancelled) {
            $this->goAheads->release($orderId, $partnerId);
        }

        if ($store === null) {
            return;
        }

        // A dealership gone from Shipping cannot be told to stop by email: staff are, so they tell it by hand (S11).
        if ($dealership === null) {
            if ($cancelled) {
                $this->alarm->alert($message, "tell:{$orderId}:{$partnerId}:{$message->kind->value}");
            }

            return;
        }

        $locale = $dealership->emailLocale === 'en' ? 'en' : 'ar';

        if ($this->writer->write($message, $store, $locale, $locale === 'en' ? $dealership->nameEn : $dealership->nameAr) === null) {
            return;
        }

        // The go-ahead once per order and dealership while it stands (DealershipGoAheads).
        if ($message->kind === MessageKind::DealershipNewOrder && ! $this->goAheads->claim($orderId, $partnerId)) {
            return;
        }

        foreach ($dealership->emails as $address) {
            $this->deliveries->emailDealership($message, $dealership->partnerId, $address);
        }
    }
}
