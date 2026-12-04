<?php

declare(strict_types=1);

namespace Modules\Ops\Application\Command\AddSmsCountry;

use Illuminate\Database\ConnectionInterface;
use Modules\Ops\Application\Audit\SmsCountryAudit;
use Modules\Ops\Application\Messages\SmsSenders;
use Modules\Ops\Application\OpsPermissions;
use Modules\Ops\Domain\Exception\CallingCodeOverlaps;
use Modules\Ops\Domain\Exception\CallingCodeTaken;
use Modules\Ops\Domain\Exception\InvalidOpsInput;
use Modules\Ops\Domain\Exception\SmsCountryTaken;
use Modules\Ops\Domain\Model\SmsCountry;
use Modules\Ops\Domain\Repository\SmsCountries;
use Modules\Platform\Public\Contracts\PlatformApi;
use Shared\Application\Authorizer;
use Shared\Application\PermissionScope;

/**
 * A country already on the list is refused, as is a calling code another country has: its provider
 * or code is changed instead. The provider is one Ops has built: `whatsapp`, or `log` where codes are written to
 * the log (owner, 2026-10-29; WhatsApp, ops.md 9.8).
 */
final readonly class AddSmsCountryHandler
{
    public const string PERMISSION = OpsPermissions::SMS_COUNTRIES_MANAGE;

    public function __construct(
        private Authorizer $authorizer,
        private SmsCountries $countries,
        private SmsSenders $senders,
        private PlatformApi $platform,
        private ConnectionInterface $db,
    ) {}

    /**
     * @throws InvalidOpsInput|SmsCountryTaken|CallingCodeTaken|CallingCodeOverlaps
     */
    public function handle(AddSmsCountry $command): void
    {
        $this->authorizer->authorize(self::PERMISSION, PermissionScope::global());
        $country = SmsCountry::add($command->countryCode, $command->callingCode, $command->provider);

        if (! in_array($country->provider(), $this->senders->names(), true)) {
            throw new InvalidOpsInput('provider', 'not a provider Ops has');
        }

        $this->db->transaction(function () use ($country): void {
            $this->countries->lock();

            if ($this->countries->byCode($country->countryCode) !== null) {
                throw new SmsCountryTaken($country->countryCode);
            }

            $holder = $this->countries->byCallingCode($country->callingCode());

            if ($holder !== null) {
                throw new CallingCodeTaken($country->callingCode(), $holder->countryCode);
            }

            // The start of another listed code, or started by one: a number's country would be unclear
            // (owner, 2026-10-30).
            $overlapping = $this->countries->overlapping($country);

            if ($overlapping !== null) {
                throw new CallingCodeOverlaps($country->callingCode(), $overlapping->callingCode(), $overlapping->countryCode);
            }

            $this->countries->add($country);
            $this->platform->recordAudit(SmsCountryAudit::added($country));
        }, 3);
    }
}
