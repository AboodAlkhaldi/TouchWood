<?php

declare(strict_types=1);

namespace Modules\Payments\Infrastructure\Settings;

use Modules\Payments\Application\Settings\WaysToPaySettings;
use Modules\Payments\Public\Contracts\PaymentsApi;
use Modules\Payments\Public\Dto\OnlinePaymentDto;
use Modules\Payments\Public\Enums\OnlinePaymentReason;
use Modules\Payments\Public\Enums\PaymentAudience;
use Modules\Payments\Public\Enums\PaymentMode;
use Modules\Platform\Public\Contracts\SettingNotes;
use Modules\Platform\Public\Contracts\SettingsSectionLine;
use Shared\Domain\ValueObject\StoreId;

/**
 * The line at the top of the Payments section of the settings page (payments.md §1.2, §1.9, gap 8.8): how
 * the store shown takes money, online and by transfer, and what is missing while either is off. Both are
 * per store, so a page showing no store has no line.
 *
 * And the notes beside the ways-to-pay switches (changes-2026-12.md §1.2 #2, #3): a switch that is on but whose
 * way cannot work says why, and a Staff contact switched off says when it is offered all the same.
 */
final readonly class PaymentsSettingsLine implements SettingNotes, SettingsSectionLine
{
    public function __construct(
        private PaymentsApi $payments,
    ) {}

    public function line(?StoreId $store): ?string
    {
        if ($store === null) {
            return null;
        }

        $gateway = $this->payments->availability($store, PaymentAudience::Individual);
        $bank = $this->payments->bankAccount($store) !== null;

        // The six switches read-only for whoever sees the section (changes-2026-12.md §1.3, P3): per account type, the
        // ways offered now - each switched on and able to work, Staff contact by itself when nothing else is.
        return implode(' · ', [
            $this->online($gateway),
            (string) __('payments::settings.line.bank_transfer.'.($bank ? 'on' : 'off')),
            (string) __('payments::settings.line.ways.individuals', ['ways' => $this->offered($store, PaymentAudience::Individual, $gateway->available, $bank)]),
            (string) __('payments::settings.line.ways.companies', ['ways' => $this->offered($store, PaymentAudience::Company, $gateway->available, $bank)]),
        ]);
    }

    /** The ways offered now to one account type, by name, as Sales offers them (sales.md §9.12). */
    private function offered(StoreId $store, PaymentAudience $audience, bool $gateway, bool $bank): string
    {
        $switches = $this->payments->waysSwitchedOn($store, $audience);
        $ways = array_keys(array_filter([
            'online' => $switches->online && $gateway,
            'transfer' => $switches->transfer && $bank,
        ]));

        if ($switches->staff || $ways === []) {
            $ways[] = 'staff';
        }

        return implode((string) __('payments::settings.line.ways.and'), array_map(static fn (string $way): string => (string) __("payments::settings.line.ways.{$way}"), $ways));
    }

    public function notes(?StoreId $store): array
    {
        if ($store === null) {
            return [];
        }

        // The same for both account types: the gateway and the bank account are the store's.
        $gateway = $this->payments->availability($store, PaymentAudience::Individual);
        $bank = $this->payments->bankAccount($store) !== null;
        $notes = [];

        foreach (PaymentAudience::cases() as $audience) {
            [$onlineKey, $transferKey, $staffKey] = WaysToPaySettings::of($audience);
            $switches = $this->payments->waysSwitchedOn($store, $audience);

            if ($switches->online && ! $gateway->available) {
                $notes[$onlineKey] = $this->gatewayNote($gateway);
            }

            if ($switches->transfer && ! $bank) {
                $notes[$transferKey] = (string) __('payments::settings.note.no_bank_account');
            }

            // Never no way at all (Q3 (c)): Staff contact by itself whenever nothing else can be offered.
            if (! $switches->staff && ! ($switches->online && $gateway->available) && ! ($switches->transfer && $bank)) {
                $notes[$staffKey] = (string) __('payments::settings.note.staff_anyway');
            }
        }

        return $notes;
    }

    private function gatewayNote(OnlinePaymentDto $gateway): string
    {
        return (string) __('payments::settings.note.'.match ($gateway->reason) {
            OnlinePaymentReason::NoGateway => 'no_gateway',
            OnlinePaymentReason::KeyRejected => 'key_rejected',
            default => 'gateway_off',
        });
    }

    private function online(OnlinePaymentDto $online): string
    {
        return (string) __('payments::settings.line.online.'.match (true) {
            $online->reason === OnlinePaymentReason::KeyRejected => 'key_rejected',
            ! $online->available => 'off',
            $online->mode === PaymentMode::Test => 'test',
            default => 'on',
        });
    }
}
