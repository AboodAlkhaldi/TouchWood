<?php

declare(strict_types=1);

namespace Modules\Ops\Application\Alerts;

use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Contracts\View\Factory as Views;
use LogicException;
use Modules\Access\Public\Contracts\AccessApi;
use Modules\Access\Public\Enums\StaffNotificationTopic;
use Modules\Access\Public\Enums\StaffStatus;
use Modules\Ops\Application\Messages\EmailAttachment;
use Modules\Ops\Application\Messages\EmailSender;
use Modules\Ops\Application\Messages\ListedPhoneCountries;
use Modules\Ops\Application\Messages\MarketingReach;
use Modules\Ops\Application\Messages\OrderUpdates;
use Modules\Ops\Application\Messages\OutgoingEmail;
use Modules\Ops\Application\Messages\ProviderFailed;
use Modules\Ops\Application\Messages\SmsSenders;
use Modules\Ops\Application\Messages\WhatsAppAlert;
use Modules\Ops\Application\OpsSettings;
use Modules\Ops\Domain\Model\SendStatus;
use Modules\Ops\Domain\Repository\SentMessages;
use Modules\Ops\Public\Enums\MessageKind;
use Modules\Platform\Public\Contracts\PlatformApi;
use Modules\Platform\Public\Dto\StoreDto;
use Modules\Sales\Public\Contracts\OrderDocuments;
use Modules\Sales\Public\Contracts\SalesReports;
use Modules\Shipping\Public\Contracts\ShippingApi;
use Shared\Domain\ValueObject\StoreId;

/**
 * Sends one queued email or WhatsApp alert of an event's message, when its job runs (ops.md §1.1, §2.2). Its
 * `ops.sent_messages` row was written QUEUED with the listener's work (§5); here, outside any
 * transaction, the person is read again - an anonymized customer, or a staff member no longer active,
 * gets nothing - and the words are written again from the module's reads, in the person's language;
 * then the provider is called and the row marked SENT. A row already SENT, or gone, sends nothing; a
 * row with nothing left to send is removed, so only what was sent is recorded. **At least once**: a
 * provider that took a message just before its row could be marked may get it again on the retry.
 *
 * Emails carry the store's logo and name (round 1 #23). The critical alert goes only to an active super
 * admin whose critical switch is on **when it leaves** (access.md amendment 81), through the
 * provider of the phone's country on the Code Countries list (amendment 90), as the security codes do: by
 * WhatsApp, a utility template of fixed words in the person's language (ops.md §9.8 point 9, W1).
 */
final readonly class EventSender
{
    /** The cream tile at the top of every email (frontend.md §1.11), a public file of the site. */
    public const string LOGO = 'icons/email-logo.png';

    public function __construct(
        private AccessApi $access,
        private PlatformApi $platform,
        private MessageWriter $writer,
        private EmailSender $emails,
        private SmsSenders $sms,
        private ListedPhoneCountries $countries,
        private SentMessages $sent,
        private Views $views,
        private Config $config,
        private AlertLinks $links,
        private SalesReports $sales,
        private OrderUpdates $orderUpdates,
        private ShippingApi $shipping,
        private OrderDocuments $documents,
    ) {}

    /** @throws ProviderFailed for the queue to try again */
    public function emailCustomer(EventMessage $message, string $customerId, string $sentId): void
    {
        if (! $this->due($sentId)) {
            return;
        }

        $customer = $this->access->customer($customerId);
        $store = $this->store($message);
        $text = $customer === null || $store === null || ! MarketingReach::mayEmailService($customer)
            ? null
            : $this->writer->write($message, $store, $customer->locale, $customer->firstName, $customer->id);

        if ($customer === null || $store === null || $text === null) {
            $this->sent->forget($sentId);

            return;
        }

        $providerId = $this->emails->send($this->email($text, $store, $customer->locale, $customer->email, trim($customer->firstName.' '.$customer->lastName)));
        $this->sent->markSent($sentId, $providerId);
    }

    /** @throws ProviderFailed for the queue to try again */
    public function emailStaff(EventMessage $message, string $staffId, string $sentId): void
    {
        if (! $this->due($sentId)) {
            return;
        }

        $staff = $this->access->staff($staffId);
        $store = $this->store($message);
        $text = $staff === null || $staff->status !== StaffStatus::Active || $store === null
            ? null
            : $this->writer->write($message, $store, $staff->locale, $staff->firstName);

        if ($staff === null || $store === null || $text === null) {
            $this->sent->forget($sentId);

            return;
        }

        if (! AlertLinks::opens($this->links->openers($message, $store->storeId()), $staff->id)) {
            $text = $text->withoutLink();
        }

        $providerId = $this->emails->send($this->email($text, $store, $staff->locale, $staff->email, trim($staff->firstName.' '.$staff->lastName)));
        $this->sent->markSent($sentId, $providerId);
    }

    /**
     * A dealership's email (§1.12: D1-D3; changes-2026-12.md §3.5) to the order email its row names, in the dealership's own
     * language, read again now with the order. The new order's email carries the order's PDF in that language (P11).
     *
     * Nothing left to send - the store gone, the order ended or given to another dealership since (D1, D3), the dealership
     * gone for D1 or D3 - removes the row, as an email's is. **What cannot be made** - the PDF or the order unreadable once its
     * words are written, or the dealership gone for a "do not deliver" (D2), which must still reach it - marks the row FAILED
     * and answers false, so the job raises S11 and staff send it by hand.
     *
     * @return bool false when the email could not be made (the row FAILED)
     *
     * @throws ProviderFailed for the queue to try again
     */
    public function emailDealership(EventMessage $message, string $partnerId, #[\SensitiveParameter] string $address, string $sentId): bool
    {
        if (! $this->due($sentId)) {
            return true;
        }

        $store = $this->store($message);
        $dealership = $store === null ? null : $this->shipping->dealership($store->storeId(), $partnerId);

        if ($store !== null && $dealership === null && $message->kind === MessageKind::DealershipCancelled) {
            $this->sent->markFailed($sentId);

            return false;
        }

        $locale = $dealership?->emailLocale === 'en' ? 'en' : 'ar';
        $name = $dealership === null ? '' : ($locale === 'en' ? $dealership->nameEn : $dealership->nameAr);
        $text = $store === null || $dealership === null ? null : $this->writer->write($message, $store, $locale, $name);

        if ($store === null || $text === null) {
            $this->sent->forget($sentId);

            return true;
        }

        $attachments = [];

        if ($message->kind === MessageKind::DealershipNewOrder) {
            $orderId = $message->string('orderId');
            $number = $this->sales->orderForMessage($orderId, $locale)?->number;
            $pdf = $number === null ? null : $this->documents->orderPdf($store->storeId(), $orderId, $locale);

            if ($pdf === null) {
                $this->sent->markFailed($sentId);

                return false;
            }

            $attachments = [new EmailAttachment('order-'.$number.'.pdf', $pdf)];
        }

        $email = $this->email($text, $store, $locale, $address, $name);
        $providerId = $this->emails->send(new OutgoingEmail($email->fromEmail, $email->fromName, $email->toEmail, $email->toName, $email->subject, $email->html, $email->text, attachments: $attachments));
        $this->sent->markSent($sentId, $providerId);

        return true;
    }

    /** @throws ProviderFailed for the queue to try again; a phone of no listed country too (the alert goes by WhatsApp) */
    public function smsStaff(EventMessage $message, string $staffId, StaffNotificationTopic $topic, string $permission, string $sentId): void
    {
        if (! $this->due($sentId)) {
            return;
        }

        $staff = $this->access->staff($staffId);
        $store = $this->store($message);
        $phone = $staff?->phone;
        $allowed = $staff !== null && $store !== null && $phone !== null && $staff->status === StaffStatus::Active && $staff->isSuperAdmin
            && StaffAlerts::critical($message) && $this->switchedOn($store, $topic, $permission, $staff->id);
        $text = $allowed ? $this->writer->write($message, $store, $staff->locale, $staff->firstName)?->sms : null;

        if ($phone === null || $text === null) {
            $this->sent->forget($sentId);

            return;
        }

        $country = $this->countries->countryOf($phone) ?? throw new ProviderFailed('No country on the Code Countries list serves this number.');
        $alert = $message->kind === MessageKind::GatewayKeyExpiring ? WhatsAppAlert::KeyExpiring : WhatsAppAlert::KeyRefused;
        $providerId = $this->sms->named($country->provider())->sendAlert($phone, $staff->locale, $alert, $text);
        $this->sent->markSent($sentId, $providerId);
    }

    /**
     * An order update by WhatsApp (§9.10): the customer and the order read again now. Nobody to send to any more - the
     * customer gone or anonymized, the phone no longer verified, the order not theirs or not this store's - removes the
     * row, as an email's is. The shipped message with no working days set for its store is FAILED at once: a person
     * must write them, and the queue's tries would not.
     *
     * @throws ProviderFailed for the queue to try again
     */
    public function whatsAppCustomer(EventMessage $message, string $customerId, string $sentId): void
    {
        if (! $this->due($sentId)) {
            return;
        }

        $customer = $this->access->customer($customerId);
        $phone = $customer?->phone;
        $locale = $customer?->locale === 'ar' ? 'ar' : 'en';
        $order = $customer === null ? null : $this->sales->orderForMessage($message->string('orderId'), $locale);

        if ($customer === null || $customer->anonymized || ! $customer->phoneVerified || $phone === null || $order === null
            || strtolower($order->customerId) !== strtolower($customer->id) || strtolower($order->storeId) !== strtolower($message->storeId)
            || ! in_array($message->kind, OrderUpdates::KINDS, true)) {
            $this->sent->forget($sentId);

            return;
        }

        $parameters = [$customer->firstName, $order->number];

        if ($message->kind === MessageKind::OrderShipped) {
            $days = trim($this->platform->setting(OpsSettings::DELIVERY_DAYS, StoreId::fromString($message->storeId))->string());

            if ($days === '') {
                $this->sent->markFailed($sentId);

                return;
            }

            // Meta refuses an empty parameter: "—" where there is no carrier or no tracking number (§9.10 point 3).
            $parameters = [...$parameters, self::orDash($order->carrier), self::orDash($order->trackingNumber), $days];
        }

        // Handed to a dealership (changes-2026-12.md §3.7, P14): its own template, "with the dealership" - the dealership and
        // its phones in place of a carrier and a number. Its name not set: not sent, as any update with no template.
        $withDealership = $message->kind === MessageKind::OrderShipped && $order->byDealership;

        if ($withDealership) {
            if (! $this->orderUpdates->isSetUp($message->kind, true)) {
                $this->sent->forget($sentId);

                return;
            }

            $parameters = [$parameters[0], $parameters[1], self::orDash($order->dealership), self::orDash(implode(' · ', $order->dealershipPhones)), $parameters[4]];
        }

        $providerId = $this->orderUpdates->send($phone, $locale, $message->kind, $parameters, $withDealership);
        $this->sent->markSent($sentId, $providerId);
    }

    /** The queue gave up on it (its last attempt failed): marked failed - never lost silently (§7). */
    public function failed(string $sentId): void
    {
        $this->sent->markFailed($sentId);
    }

    /** Whether the row is still waiting to go: not sent yet, and not removed with its customer (§6). */
    private function due(string $sentId): bool
    {
        $status = $this->sent->status($sentId);

        return $status !== null && $status !== SendStatus::Sent;
    }

    /** The person's critical-SMS switch now, as the alert's own read gives it (access.md amendments 80, 81). */
    private function switchedOn(StoreDto $store, StaffNotificationTopic $topic, string $permission, string $staffId): bool
    {
        foreach ($this->access->staffToAlert($store->storeId(), $topic, $permission) as $recipient) {
            if (strtolower($recipient->staffId) === strtolower($staffId)) {
                return $recipient->criticalSms;
            }
        }

        return false;
    }

    private function email(MessageText $text, StoreDto $store, string $locale, #[\SensitiveParameter] string $to, string $toName): OutgoingEmail
    {
        $locale = $locale === 'ar' ? 'ar' : 'en';
        $brand = $store->name->in($locale);
        $link = $text->link === null ? null : $this->root().$text->link;

        return new OutgoingEmail(
            (string) $this->config->get('mail.from.address'),
            $brand,
            $to,
            $toName === '' ? null : $toName,
            $text->subject,
            $this->views->make('ops::mail.event', [
                'lines' => $text->lines,
                'summary' => $text->summary,
                'action' => $text->action,
                'link' => $link,
                'trackLink' => $text->trackLink,
                'trackAction' => $text->trackAction,
                'locale' => $locale,
                'brand' => $brand,
                'logo' => $this->root().'/'.self::LOGO,
                'direction' => $locale === 'ar' ? 'rtl' : 'ltr',
            ])->render(),
            implode("\n\n", [
                ...$text->lines,
                ...($text->summary === [] ? [] : [implode("\n", array_map(static fn (array $row): string => "{$row['label']}: {$row['value']}", $text->summary))]),
                ...($text->trackLink === null ? [] : ["{$text->trackAction}: {$text->trackLink}"]),
                ...($link === null ? [] : ["{$text->action}: {$link}"]),
            ]),
        );
    }

    private static function orDash(?string $text): string
    {
        return $text === null || trim($text) === '' ? '—' : trim($text);
    }

    private function store(EventMessage $message): ?StoreDto
    {
        return $this->platform->store(StoreId::fromString($message->storeId));
    }

    /** The shop's own address - APP_URL, never the request's host. */
    private function root(): string
    {
        $root = $this->config->get('app.url');

        if (! is_string($root) || $root === '') {
            throw new LogicException('APP_URL must be set: every link an email carries is built on it.');
        }

        return rtrim($root, '/');
    }
}
