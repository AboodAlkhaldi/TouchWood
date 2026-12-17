<?php

declare(strict_types=1);

use Database\Seeders\PlatformSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Access\Application\Permission\InMemoryPermissionCatalog;
use Modules\Access\Domain\ValueObject\RoleLevel;
use Modules\Access\Public\Enums\PermissionKind;
use Modules\Payments\Application\Command\ChangeKeys\ChangeKeys;
use Modules\Payments\Application\Command\ChangeKeys\ChangeKeysHandler;
use Modules\Payments\Application\Command\SwitchGateway\SwitchGateway;
use Modules\Payments\Application\Command\SwitchGateway\SwitchGatewayHandler;
use Modules\Payments\Application\Gateway\KeyTester;
use Modules\Payments\Application\PaymentsPermissions;
use Modules\Payments\Application\Settings\BankAccountSettings;
use Modules\Payments\Application\Settings\WaysToPaySettings;
use Modules\Payments\Public\Contracts\PaymentsApi;
use Modules\Payments\Public\Enums\PaymentAudience;
use Modules\Platform\Application\Command\UpdateSetting\UpdateSetting;
use Modules\Platform\Application\Command\UpdateSetting\UpdateSettingHandler;
use Modules\Platform\Application\Settings\InMemorySettingsSectionLines;
use Modules\Platform\Public\Contracts\PlatformApi;
use Modules\Platform\Public\Contracts\SettingNotes;
use Modules\Platform\Public\Contracts\SettingsRegistry;
use Modules\Platform\Public\Enums\SettingScope;
use Modules\Platform\Public\Enums\SettingType;
use Modules\Platform\Public\PlatformPermissions;
use Shared\Application\Unauthorized;
use Shared\Domain\ValueObject\StoreId;
use Tests\Modules\Access\Support\AccessFixtures as Fx;

use function Pest\Laravel\seed;

/*
| The ways to pay as six switches per store (changes-2026-12.md §1.2, owner 2026-12-17): Platform settings declared by
| Payments, flipped only by a Super Admin under the reserved `payments.ways.manage`, starting as the ways were before
| them. The bank account stays the store's admins'. Beside a switch that is on and cannot work, the settings page says
| why. Which ways checkout offers is Sales's (tests/Modules/Sales/Integration/WaysToPayTest.php).
|
| Every helper here is named after this file's subject: a Pest file's functions are global.
*/

uses(RefreshDatabase::class);

beforeEach(function () {
    seed(PlatformSeeder::class);
    app()->instance(KeyTester::class, new class implements KeyTester
    {
        public function test(string $apiBase, #[SensitiveParameter] string $key, string $currencyCode): void {}
    });
});

function waysSettingStore(string $code): StoreId
{
    return app(PlatformApi::class)->storeByCode($code)?->storeId() ?? throw new LogicException("Store {$code} is not seeded.");
}

function waysSettingSave(string $key, string $storeCode, mixed $value): void
{
    app(UpdateSettingHandler::class)->handle(new UpdateSetting($key, $storeCode, $value));
}

/** @return array{bool, bool, bool} online, transfer, staff */
function waysSettingRead(string $storeCode, PaymentAudience $audience): array
{
    $ways = app(PaymentsApi::class)->waysSwitchedOn(waysSettingStore($storeCode), $audience);

    return [$ways->online, $ways->transfer, $ways->staff];
}

/** @return array<string, string> */
function waysSettingNotes(string $storeCode): array
{
    app()->setLocale('en');
    $line = app(InMemorySettingsSectionLines::class)->for('payments');

    return $line instanceof SettingNotes ? $line->notes(waysSettingStore($storeCode)) : throw new LogicException('Payments gives no notes.');
}

it('declares six per-store switches under the reserved Super Admin job, starting as the ways were (P2)', function () {
    $defaults = [
        WaysToPaySettings::INDIVIDUAL_ONLINE => true,
        WaysToPaySettings::INDIVIDUAL_TRANSFER => false,
        WaysToPaySettings::INDIVIDUAL_STAFF => true,
        WaysToPaySettings::COMPANY_ONLINE => false,
        WaysToPaySettings::COMPANY_TRANSFER => true,
        WaysToPaySettings::COMPANY_STAFF => true,
    ];

    foreach ($defaults as $key => $default) {
        $definition = app(SettingsRegistry::class)->definition($key);

        expect($definition?->scope)->toBe(SettingScope::Store)
            ->and($definition?->type)->toBe(SettingType::Boolean)
            ->and($definition?->default)->toBe($default)
            ->and($definition?->permission)->toBe(PaymentsPermissions::WAYS_MANAGE)
            ->and($definition?->onSettingsPage)->toBeTrue();
    }

    $permission = app(InMemoryPermissionCatalog::class)->definition(PaymentsPermissions::WAYS_MANAGE);

    expect($permission?->reserved)->toBeTrue()
        ->and($permission?->kind)->toBe(PermissionKind::PerStore)
        ->and(waysSettingRead('sa', PaymentAudience::Individual))->toBe([true, false, true])
        ->and(waysSettingRead('sa', PaymentAudience::Company))->toBe([false, true, true]);
});

it('lets a Super Admin flip a switch, and an admin of the store only the bank account (R2-2, R3-7)', function () {
    Fx::actAsStaff(Fx::staffWith([PlatformPermissions::SETTINGS_UPDATE, PaymentsPermissions::BANK_ACCOUNT_UPDATE], ['sa'], RoleLevel::Admin));

    expect(fn () => waysSettingSave(WaysToPaySettings::COMPANY_ONLINE, 'sa', true))->toThrow(Unauthorized::class)
        ->and(fn () => waysSettingSave(WaysToPaySettings::INDIVIDUAL_STAFF, 'sa', false))->toThrow(Unauthorized::class);

    waysSettingSave(BankAccountSettings::IBAN, 'sa', 'GB82 WEST 1234 5698 7654 32');

    expect(app(PlatformApi::class)->setting(BankAccountSettings::IBAN, waysSettingStore('sa'))->string())->toBe('GB82 WEST 1234 5698 7654 32')
        ->and(waysSettingRead('sa', PaymentAudience::Company))->toBe([false, true, true]);

    Fx::actAsStaff(Fx::staff(superAdmin: true));
    waysSettingSave(WaysToPaySettings::COMPANY_ONLINE, 'sa', true);
    waysSettingSave(BankAccountSettings::BANK, 'sa', 'Al Noor Bank');

    expect(waysSettingRead('sa', PaymentAudience::Company))->toBe([true, true, true])
        ->and(app(PlatformApi::class)->setting(BankAccountSettings::BANK, waysSettingStore('sa'))->string())->toBe('Al Noor Bank');
});

it('keeps each store\'s switches its own (owner: "KSA and not in Egypt")', function () {
    Fx::actAsStaff(Fx::staff(superAdmin: true));
    waysSettingSave(WaysToPaySettings::INDIVIDUAL_TRANSFER, 'sa', true);
    waysSettingSave(WaysToPaySettings::INDIVIDUAL_ONLINE, 'sa', false);
    waysSettingSave(WaysToPaySettings::COMPANY_STAFF, 'eg', false);

    expect(waysSettingRead('sa', PaymentAudience::Individual))->toBe([false, true, true])
        ->and(waysSettingRead('eg', PaymentAudience::Individual))->toBe([true, false, true])
        ->and(waysSettingRead('sa', PaymentAudience::Company))->toBe([false, true, true])
        ->and(waysSettingRead('eg', PaymentAudience::Company))->toBe([false, true, false]);
});

it('gives a company the same gateway answer as an individual: its switch decides (§1.2 #5)', function () {
    Fx::actAsStaff(Fx::staff(superAdmin: true));
    app(ChangeKeysHandler::class)->handle(new ChangeKeys(Fx::storeId('sa'), 'LIVE', 'sk_key_ABC123', 'whsec_secret_1', '2030-12-31'));
    app(SwitchGatewayHandler::class)->handle(new SwitchGateway(Fx::storeId('sa'), true));

    expect(app(PaymentsApi::class)->availability(waysSettingStore('sa'), PaymentAudience::Company)->available)->toBeTrue()
        ->and(app(PaymentsApi::class)->availability(waysSettingStore('sa'), PaymentAudience::Individual)->available)->toBeTrue();
});

describe('the reasons beside the switches (§1.2 #2, #3)', function () {
    it('says why a switch that is on cannot work, and nothing for one that is off', function () {
        // The starting values, with no gateway and no bank account: individuals' Online and companies' Transfer.
        expect(waysSettingNotes('sa'))->toBe([
            WaysToPaySettings::INDIVIDUAL_ONLINE => 'The gateway is not set up',
            WaysToPaySettings::COMPANY_TRANSFER => 'The bank account is not filled in',
        ]);

        Fx::actAsStaff(Fx::staff(superAdmin: true));
        app(ChangeKeysHandler::class)->handle(new ChangeKeys(Fx::storeId('sa'), 'LIVE', 'sk_key_ABC123', 'whsec_secret_1', '2030-12-31'));
        waysSettingSave(WaysToPaySettings::COMPANY_ONLINE, 'sa', true);

        expect(waysSettingNotes('sa'))->toBe([
            WaysToPaySettings::INDIVIDUAL_ONLINE => 'The gateway is off',
            WaysToPaySettings::COMPANY_ONLINE => 'The gateway is off',
            WaysToPaySettings::COMPANY_TRANSFER => 'The bank account is not filled in',
        ]);

        app(SwitchGatewayHandler::class)->handle(new SwitchGateway(Fx::storeId('sa'), true));
        waysSettingSave(BankAccountSettings::IBAN, 'sa', 'GB82 WEST 1234 5698 7654 32');
        waysSettingSave(BankAccountSettings::BANK, 'sa', 'Al Noor Bank');
        waysSettingSave(BankAccountSettings::HOLDER, 'sa', 'TouchWood Trading');

        expect(waysSettingNotes('sa'))->toBe([]);
    });

    it('says Staff contact is offered all the same while nothing else can be', function () {
        Fx::actAsStaff(Fx::staff(superAdmin: true));
        waysSettingSave(WaysToPaySettings::INDIVIDUAL_STAFF, 'sa', false);
        waysSettingSave(WaysToPaySettings::COMPANY_STAFF, 'sa', false);
        waysSettingSave(WaysToPaySettings::COMPANY_TRANSFER, 'sa', false);

        expect(waysSettingNotes('sa'))->toBe([
            WaysToPaySettings::INDIVIDUAL_ONLINE => 'The gateway is not set up',
            WaysToPaySettings::INDIVIDUAL_STAFF => 'Offered all the same: no other way can be offered',
            WaysToPaySettings::COMPANY_STAFF => 'Offered all the same: no other way can be offered',
        ])
            // Each store's own: Egypt's are as they started.
            ->and(array_keys(waysSettingNotes('eg')))->toBe([WaysToPaySettings::INDIVIDUAL_ONLINE, WaysToPaySettings::COMPANY_TRANSFER]);
    });
});
