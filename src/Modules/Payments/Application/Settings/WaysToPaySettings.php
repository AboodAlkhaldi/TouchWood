<?php

declare(strict_types=1);

namespace Modules\Payments\Application\Settings;

use Modules\Payments\Application\PaymentsPermissions;
use Modules\Payments\Public\Enums\PaymentAudience;
use Modules\Platform\Public\Dto\SettingDefinitionDto;
use Modules\Platform\Public\Enums\SettingScope;
use Modules\Platform\Public\Enums\SettingType;

/**
 * The ways to pay as six switches per store, one per way and per account type (changes-2026-12.md §1.2, owner
 * 2026-12-17): flipped only by a Super Admin (`payments.ways.manage`). They start as the ways were before them,
 * so nothing changes on the day they ship (P2): individuals Online and Staff contact, companies Bank transfer and
 * Staff contact. A switch only allows its way: Sales offers it while the way can also work (§1.2 #2, #3).
 */
final class WaysToPaySettings
{
    public const string INDIVIDUAL_ONLINE = 'payments.ways.individual.online';

    public const string INDIVIDUAL_TRANSFER = 'payments.ways.individual.transfer';

    public const string INDIVIDUAL_STAFF = 'payments.ways.individual.staff';

    public const string COMPANY_ONLINE = 'payments.ways.company.online';

    public const string COMPANY_TRANSFER = 'payments.ways.company.transfer';

    public const string COMPANY_STAFF = 'payments.ways.company.staff';

    /**
     * The three switches of one account type: online, transfer, staff contact.
     *
     * @return array{string, string, string}
     */
    public static function of(PaymentAudience $audience): array
    {
        return $audience === PaymentAudience::Company
            ? [self::COMPANY_ONLINE, self::COMPANY_TRANSFER, self::COMPANY_STAFF]
            : [self::INDIVIDUAL_ONLINE, self::INDIVIDUAL_TRANSFER, self::INDIVIDUAL_STAFF];
    }

    /**
     * @return list<SettingDefinitionDto>
     */
    public static function definitions(): array
    {
        return [
            self::setting(self::INDIVIDUAL_ONLINE, true),
            self::setting(self::INDIVIDUAL_TRANSFER, false),
            self::setting(self::INDIVIDUAL_STAFF, true),
            self::setting(self::COMPANY_ONLINE, false),
            self::setting(self::COMPANY_TRANSFER, true),
            self::setting(self::COMPANY_STAFF, true),
        ];
    }

    private static function setting(string $key, bool $default): SettingDefinitionDto
    {
        return new SettingDefinitionDto($key, SettingScope::Store, SettingType::Boolean, [], $default, PaymentsPermissions::WAYS_MANAGE);
    }
}
