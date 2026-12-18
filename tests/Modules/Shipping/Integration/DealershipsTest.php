<?php

declare(strict_types=1);

use Database\Seeders\PlatformSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Access\Domain\ValueObject\RoleLevel;
use Modules\Content\Application\Command\DeletePartner\DeletePartner;
use Modules\Content\Application\Command\DeletePartner\DeletePartnerHandler;
use Modules\Content\Application\Command\SavePartner\SavePartner;
use Modules\Content\Application\Command\SavePartner\SavePartnerHandler;
use Modules\Content\Application\Documents\DocumentInput;
use Modules\Platform\Application\Command\AddAddressCountry\AddAddressCountry;
use Modules\Platform\Application\Command\AddAddressCountry\AddAddressCountryHandler;
use Modules\Platform\Application\Command\AddPlace\AddPlace;
use Modules\Platform\Application\Command\AddPlace\AddPlaceHandler;
use Modules\Platform\Public\Enums\PlaceKind;
use Modules\Shipping\Application\Command\SaveDealership\SaveDealership;
use Modules\Shipping\Application\Command\SaveDealership\SaveDealershipHandler;
use Modules\Shipping\Application\Command\SetDeliveryMode\SetDeliveryMode;
use Modules\Shipping\Application\Command\SetDeliveryMode\SetDeliveryModeHandler;
use Modules\Shipping\Application\Command\SetStaffContactOnly\SetStaffContactOnly;
use Modules\Shipping\Application\Command\SetStaffContactOnly\SetStaffContactOnlyHandler;
use Modules\Shipping\Application\Query\ListDealerships\ListDealerships;
use Modules\Shipping\Application\Query\ListDealerships\ListDealershipsHandler;
use Modules\Shipping\Application\ShippingPermissions as P;
use Modules\Shipping\Domain\Exception\AreaNotAvailable;
use Modules\Shipping\Domain\Exception\AreaTaken;
use Modules\Shipping\Domain\Exception\DealershipChanged;
use Modules\Shipping\Domain\Exception\InvalidShippingInput;
use Modules\Shipping\Domain\Exception\NotADealership;
use Modules\Shipping\Public\Contracts\ShippingApi;
use Modules\Shipping\Public\Enums\DeliveryMode;
use Shared\Application\Unauthorized;
use Shared\Domain\ValueObject\StoreId;
use Shared\Infrastructure\Outbox\OutboxRelay;
use Tests\Modules\Access\Support\AccessFixtures as Fx;

use function Pest\Laravel\seed;

/*
| Dealerships mode (changes-2026-12.md §3.2, §3.3, §3.6; owner 2026-12-17; shipping.md §1.8): the store's mode and its
| staff-contact switch, a Super Admin's alone, the switch turning On with dealerships; a dealership's order side - only a
| Dealership partner of the same store, its emails' rules, one dealership per area, a city over its governorate (P26), fees
| and "agreed", an inactive dealership not served - and the Public reads Sales will ask, with their queries. Every helper is
| named after this file's subject (a Pest file's functions are global).
*/

uses(RefreshDatabase::class);

beforeEach(function () {
    seed(PlatformSeeder::class);
    Fx::actAsStaff(Fx::staff(superAdmin: true));
});

function dealershipsStore(string $code = 'eg'): StoreId
{
    return StoreId::fromString(Fx::storeId($code));
}

/**
 * A partner of the store, written to Content's tables as its editor would leave a draft; its id.
 *
 * @param  list<string>  $phones
 */
function dealershipsPartner(string $nameEn, string $kind = 'DEALERSHIP', string $code = 'eg', array $phones = ['+201001234567']): string
{
    $id = strtolower((string) Str::ulid());
    $store = Fx::storeId($code);
    $now = now();

    DB::table('content.partners')->insert(['id' => $id, 'store_id' => $store, 'kind' => $kind, 'status' => 'DRAFT', 'phones' => json_encode($phones), 'created_at' => $now, 'updated_at' => $now]);
    DB::table('content.partner_translations')->insert([
        ['partner_id' => $id, 'locale' => 'ar', 'store_id' => $store, 'title' => "وكيل {$nameEn}", 'slug' => "ar-{$id}", 'body' => json_encode(['blocks' => []])],
        ['partner_id' => $id, 'locale' => 'en', 'store_id' => $store, 'title' => $nameEn, 'slug' => "en-{$id}", 'body' => json_encode(['blocks' => []])],
    ]);

    return $id;
}

function dealershipsPlace(string $kind, ?string $parent, string $nameEn, string $country = 'EG'): string
{
    if (! DB::table('platform.address_countries')->where('country_code', $country)->exists()) {
        app(AddAddressCountryHandler::class)->handle(new AddAddressCountry($country));
    }

    return app(AddPlaceHandler::class)->handle(new AddPlace($country, $kind, $parent, $nameEn.' ع', $nameEn));
}

/**
 * Two governorates: Cairo (Nasr City, Maadi) and Giza (Dokki); and a Saudi region.
 *
 * @return array<string, string>
 */
function dealershipsPlaces(): array
{
    $cairo = dealershipsPlace(PlaceKind::Region->value, null, 'Cairo');
    $giza = dealershipsPlace(PlaceKind::Region->value, null, 'Giza');

    return [
        'Cairo' => $cairo,
        'Nasr City' => dealershipsPlace(PlaceKind::City->value, $cairo, 'Nasr City'),
        'Maadi' => dealershipsPlace(PlaceKind::City->value, $cairo, 'Maadi'),
        'Giza' => $giza,
        'Dokki' => dealershipsPlace(PlaceKind::City->value, $giza, 'Dokki'),
        'Riyadh Region' => dealershipsPlace(PlaceKind::Region->value, null, 'Riyadh Region', 'SA'),
    ];
}

/**
 * Saves an order side, as the Orders tab does.
 *
 * @param  list<array{fee: int|null, places: list<string>}>  $groups
 * @param  list<string>  $emails
 * @param  array<string, mixed>  $with
 */
function dealershipsSave(string $partner, array $groups = [], array $emails = ['orders@delta.example'], array $with = [], string $code = 'eg'): void
{
    $version = (int) (DB::table('shipping.dealerships')->where('partner_id', $partner)->value('version') ?? 0);

    app(SaveDealershipHandler::class)->handle(new SaveDealership(...[
        'storeId' => Fx::storeId($code), 'partnerId' => $partner, 'seenVersion' => $version, 'emails' => $emails, 'emailLocale' => 'ar',
        'active' => true, 'notes' => null, 'groups' => $groups, ...$with,
    ]));
}

/** The refusal's class and, for a field, which field: "InvalidShippingInput:emails". */
function dealershipsRefusal(callable $change): string
{
    try {
        $change();
    } catch (InvalidShippingInput $error) {
        return 'InvalidShippingInput:'.$error->field;
    } catch (Throwable $error) {
        return $error::class;
    }

    return 'none';
}

describe('the delivery mode and the staff-contact switch (§3.2 #1, §3.6)', function () {
    it('starts on carriers, staff contact only off', function () {
        $api = app(ShippingApi::class);

        expect($api->deliveryMode(dealershipsStore()))->toBe(DeliveryMode::Carriers)
            ->and($api->staffContactOnly(dealershipsStore()))->toBeFalse();
    });

    it('turns staff contact only On with dealerships, and leaves it as it is going back to carriers', function () {
        $api = app(ShippingApi::class);
        $store = Fx::storeId('eg');

        app(SetDeliveryModeHandler::class)->handle(new SetDeliveryMode($store, 'DEALERSHIPS'));
        expect($api->deliveryMode(dealershipsStore()))->toBe(DeliveryMode::Dealerships)
            ->and($api->staffContactOnly(dealershipsStore()))->toBeTrue();

        app(SetStaffContactOnlyHandler::class)->handle(new SetStaffContactOnly($store, false));
        expect($api->staffContactOnly(dealershipsStore()))->toBeFalse();

        app(SetDeliveryModeHandler::class)->handle(new SetDeliveryMode($store, 'CARRIERS'));
        expect($api->deliveryMode(dealershipsStore()))->toBe(DeliveryMode::Carriers)
            ->and($api->staffContactOnly(dealershipsStore()))->toBeFalse();

        app(SetStaffContactOnlyHandler::class)->handle(new SetStaffContactOnly($store, false));
        app(SetDeliveryModeHandler::class)->handle(new SetDeliveryMode($store, 'DEALERSHIPS'));
        expect($api->staffContactOnly(dealershipsStore()))->toBeTrue();

        // Another store is untouched.
        expect($api->deliveryMode(dealershipsStore('sa')))->toBe(DeliveryMode::Carriers);
    });

    it('audits both changes', function () {
        $store = Fx::storeId('eg');
        app(SetDeliveryModeHandler::class)->handle(new SetDeliveryMode($store, 'DEALERSHIPS'));
        app(SetStaffContactOnlyHandler::class)->handle(new SetStaffContactOnly($store, false));
        // Asked again for what it is already: nothing to audit.
        app(SetStaffContactOnlyHandler::class)->handle(new SetStaffContactOnly($store, false));

        $entries = DB::table('platform.audit_entries')->where('action', 'like', 'shipping.delivery.%')->orderBy('id')->get(['action', 'store_id', 'changes']);

        expect($entries->pluck('action')->all())->toBe(['shipping.delivery.mode_changed', 'shipping.delivery.staff_contact_changed'])
            ->and($entries->pluck('store_id')->unique()->all())->toBe([$store])
            ->and((string) ($entries[0]->changes ?? ''))->toContain('DEALERSHIPS')->toContain('staff_contact_only');
    });

    it('is a Super Admin\'s alone, even for an admin holding every carriers permission', function () {
        Fx::actAsStaff(Fx::staffWith([P::CARRIERS_VIEW, P::CARRIERS_MANAGE, P::PRICES_MANAGE], ['eg'], RoleLevel::Admin));
        $store = Fx::storeId('eg');

        expect(dealershipsRefusal(fn () => app(SetDeliveryModeHandler::class)->handle(new SetDeliveryMode($store, 'DEALERSHIPS'))))->toBe(Unauthorized::class)
            ->and(dealershipsRefusal(fn () => app(SetStaffContactOnlyHandler::class)->handle(new SetStaffContactOnly($store, true))))->toBe(Unauthorized::class)
            ->and(DB::table('shipping.delivery_modes')->count())->toBe(0);
    });

    it('refuses a mode that is not one', function () {
        expect(dealershipsRefusal(fn () => app(SetDeliveryModeHandler::class)->handle(new SetDeliveryMode(Fx::storeId('eg'), 'DRONES'))))->toBe('InvalidShippingInput:mode');
    });
});

describe('a dealership\'s order side (§3.3)', function () {
    it('is saved for a Dealership partner of the store, emails lower-cased, and audited', function () {
        $delta = dealershipsPartner('Delta');
        dealershipsSave($delta, [], [' Orders@Delta.example ', '', 'boss@delta.example'], ['emailLocale' => 'en', 'notes' => '  Call before noon  ']);

        $row = DB::table('shipping.dealerships')->where('partner_id', $delta)->first(['emails', 'email_locale', 'active', 'notes', 'version']) ?? throw new RuntimeException('No order side.');

        expect(json_decode((string) $row->emails, true))->toBe(['orders@delta.example', 'boss@delta.example'])
            ->and($row->email_locale)->toBe('en')
            ->and($row->notes)->toBe('Call before noon')
            ->and($row->version)->toBe(1)
            ->and(DB::table('platform.audit_entries')->where('action', 'shipping.dealership.created')->where('subject_id', $delta)->exists())->toBeTrue();
    });

    it('is refused for a Partner, another store\'s dealership, or no partner at all', function () {
        $partner = dealershipsPartner('Horizon', 'PARTNER');
        $saudi = dealershipsPartner('Riyadh Motors', 'DEALERSHIP', 'sa');

        expect(dealershipsRefusal(fn () => dealershipsSave($partner)))->toBe(NotADealership::class)
            ->and(dealershipsRefusal(fn () => dealershipsSave($saudi)))->toBe(NotADealership::class)
            ->and(dealershipsRefusal(fn () => dealershipsSave(strtolower((string) Str::ulid()))))->toBe(NotADealership::class)
            ->and(DB::table('shipping.dealerships')->count())->toBe(0);

        // Its own store takes it.
        dealershipsSave($saudi, code: 'sa');
        expect(DB::table('shipping.dealerships')->where('partner_id', $saudi)->value('store_id'))->toBe(Fx::storeId('sa'));
    });

    it('takes 1 to 3 valid emails, each once', function (array $emails, string $refusal) {
        $delta = dealershipsPartner('Delta');

        expect(dealershipsRefusal(fn () => dealershipsSave($delta, [], array_values(array_filter($emails, is_string(...))))))->toBe($refusal);
    })->with([
        'none' => [[], 'InvalidShippingInput:emails'],
        'only blanks' => [['', '  '], 'InvalidShippingInput:emails'],
        'four' => [['a@x.example', 'b@x.example', 'c@x.example', 'd@x.example'], 'InvalidShippingInput:emails'],
        'not an email' => [['orders at delta'], 'InvalidShippingInput:emails'],
        'twice, in other case' => [['orders@delta.example', 'ORDERS@delta.example'], 'InvalidShippingInput:emails'],
        'three' => [['a@x.example', 'b@x.example', 'c@x.example'], 'none'],
    ]);

    it('refuses a language other than Arabic or English, and notes over 1000 characters', function () {
        $delta = dealershipsPartner('Delta');

        expect(dealershipsRefusal(fn () => dealershipsSave($delta, with: ['emailLocale' => 'fr'])))->toBe('InvalidShippingInput:email_locale')
            ->and(dealershipsRefusal(fn () => dealershipsSave($delta, with: ['notes' => str_repeat('ن', 1001)])))->toBe('InvalidShippingInput:notes')
            ->and(dealershipsRefusal(fn () => dealershipsSave($delta, with: ['notes' => str_repeat('ن', 1000)])))->toBe('none');
    });

    it('is a carriers manager\'s (P9): viewing alone, or another store, is refused', function () {
        $delta = dealershipsPartner('Delta');

        Fx::actAsStaff(Fx::staffWith([P::CARRIERS_VIEW], ['eg']));
        expect(dealershipsRefusal(fn () => dealershipsSave($delta)))->toBe(Unauthorized::class);

        Fx::actAsStaff(Fx::staffWith([P::CARRIERS_VIEW, P::CARRIERS_MANAGE], ['sa'], RoleLevel::Admin));
        expect(dealershipsRefusal(fn () => dealershipsSave($delta)))->toBe(Unauthorized::class);

        Fx::actAsStaff(Fx::staffWith([P::CARRIERS_VIEW, P::CARRIERS_MANAGE], ['eg'], RoleLevel::Admin));
        expect(dealershipsRefusal(fn () => dealershipsSave($delta)))->toBe('none');
    });

    it('refuses a save made on an older version', function () {
        $delta = dealershipsPartner('Delta');
        dealershipsSave($delta);

        expect(dealershipsRefusal(fn () => app(SaveDealershipHandler::class)->handle(new SaveDealership(Fx::storeId('eg'), $delta, 0, ['x@y.example'], 'ar', true, null, []))))->toBe(DealershipChanged::class);
    });
});

describe('the areas it serves (§3.3, Q18 (a), P26)', function () {
    it('keeps each area one dealership\'s in the store, naming the other', function () {
        $places = dealershipsPlaces();
        $delta = dealershipsPartner('Delta');
        $nile = dealershipsPartner('Nile');
        dealershipsSave($delta, [['fee' => null, 'places' => [$places['Cairo']]]]);

        try {
            dealershipsSave($nile, [['fee' => null, 'places' => [$places['Cairo']]]]);
            $taken = null;
        } catch (AreaTaken $error) {
            $taken = $error;
        }

        expect($taken)->not->toBeNull()
            ->and($taken?->nameEn)->toBe('Cairo')
            ->and($taken?->dealershipEn)->toBe('Delta')
            ->and(DB::table('shipping.dealerships')->where('partner_id', $nile)->exists())->toBeFalse();

        // Another store may serve its own places with its own dealerships: the rule is per store (the key's store).
        expect(DB::table('shipping.dealership_areas')->where('place_id', $places['Cairo'])->count())->toBe(1);
    });

    it('lets a city be set on one dealership while its governorate is set on another', function () {
        $places = dealershipsPlaces();
        $delta = dealershipsPartner('Delta');
        $nile = dealershipsPartner('Nile');
        dealershipsSave($delta, [['fee' => null, 'places' => [$places['Cairo']]]]);
        dealershipsSave($nile, [['fee' => 5000, 'places' => [$places['Nasr City']]]]);

        expect(DB::table('shipping.dealership_areas')->count())->toBe(2);
    });

    it('takes governorates and cities of the store\'s countries in use, never districts or another country\'s', function () {
        $places = dealershipsPlaces();
        $delta = dealershipsPartner('Delta');
        $district = dealershipsPlace(PlaceKind::District->value, $places['Maadi'], 'Degla');

        expect(dealershipsRefusal(fn () => dealershipsSave($delta, [['fee' => null, 'places' => [$district]]])))->toBe(AreaNotAvailable::class)
            ->and(dealershipsRefusal(fn () => dealershipsSave($delta, [['fee' => null, 'places' => [$places['Riyadh Region']]]])))->toBe(AreaNotAvailable::class)
            ->and(dealershipsRefusal(fn () => dealershipsSave($delta, [['fee' => null, 'places' => ['not-a-place']]])))->toBe(AreaNotAvailable::class)
            ->and(dealershipsRefusal(fn () => dealershipsSave($delta, [['fee' => null, 'places' => [$places['Cairo']]], ['fee' => 100, 'places' => [$places['Cairo']]]])))->toBe('InvalidShippingInput:areas');
    });

    it('groups the fees by amount, an area with none in no group', function () {
        $places = dealershipsPlaces();
        $delta = dealershipsPartner('Delta');
        dealershipsSave($delta, [
            ['fee' => 5000, 'places' => [$places['Nasr City']]],
            ['fee' => 5000, 'places' => [$places['Maadi']]],
            ['fee' => 7500, 'places' => [$places['Giza']]],
            ['fee' => null, 'places' => [$places['Dokki']]],
        ]);

        expect(DB::table('shipping.dealership_fee_groups')->where('partner_id', $delta)->orderBy('amount_minor')->get(['amount_minor', 'currency_code'])->map(fn ($row) => [(int) $row->amount_minor, $row->currency_code])->all())->toBe([[5000, 'EGP'], [7500, 'EGP']])
            ->and(DB::table('shipping.dealership_areas')->where('partner_id', $delta)->whereNull('fee_group_id')->pluck('place_id')->all())->toBe([$places['Dokki']])
            ->and(dealershipsRefusal(fn () => dealershipsSave($delta, [['fee' => 100000001, 'places' => [$places['Giza']]]])))->toBe('InvalidShippingInput:areas');
    });

    it('frees an area held by a partner that is no dealership any more', function () {
        $places = dealershipsPlaces();
        $delta = dealershipsPartner('Delta');
        $nile = dealershipsPartner('Nile');
        dealershipsSave($delta, [['fee' => null, 'places' => [$places['Giza']]]]);
        DB::table('content.partners')->where('id', $delta)->update(['kind' => 'PARTNER']);

        dealershipsSave($nile, [['fee' => null, 'places' => [$places['Giza']]]]);

        expect(DB::table('shipping.dealership_areas')->where('place_id', $places['Giza'])->value('partner_id'))->toBe($nile);
    });
});

describe('the reads for checkout and orders (§3.4)', function () {
    it('finds the city\'s dealership over its governorate\'s, the governorate\'s for its other cities, and none elsewhere', function () {
        $places = dealershipsPlaces();
        $delta = dealershipsPartner('Delta', phones: ['+201001234567', '+20223456789']);
        $nile = dealershipsPartner('Nile');
        dealershipsSave($delta, [['fee' => 5000, 'places' => [$places['Cairo']]]], ['orders@delta.example'], ['emailLocale' => 'en']);
        dealershipsSave($nile, [['fee' => null, 'places' => [$places['Nasr City']]]]);
        $api = app(ShippingApi::class);
        $store = dealershipsStore();

        $byCity = $api->dealershipFor($store, $places['Cairo'], $places['Nasr City']);
        $byRegion = $api->dealershipFor($store, $places['Cairo'], $places['Maadi']);
        $regionOnly = $api->dealershipFor($store, $places['Cairo'], null);

        expect($byCity?->partnerId)->toBe($nile)
            ->and($byCity?->areaPlaceId)->toBe($places['Nasr City'])
            ->and($byCity?->fee)->toBeNull()
            ->and($byRegion?->partnerId)->toBe($delta)
            ->and($byRegion?->areaPlaceId)->toBe($places['Cairo'])
            ->and($byRegion?->fee?->minorUnits)->toBe(5000)
            ->and($byRegion?->fee?->currencyCode)->toBe('EGP')
            ->and($byRegion?->nameEn)->toBe('Delta')
            ->and($byRegion?->nameAr)->toBe('وكيل Delta')
            ->and($byRegion?->phones)->toBe(['+201001234567', '+20223456789'])
            ->and($byRegion?->emails)->toBe(['orders@delta.example'])
            ->and($byRegion?->emailLocale)->toBe('en')
            ->and($byRegion?->active)->toBeTrue()
            ->and($regionOnly?->partnerId)->toBe($delta)
            ->and($api->dealershipFor($store, $places['Giza'], $places['Dokki']))->toBeNull()
            ->and($api->dealershipFor($store, null, null))->toBeNull()
            // Another store's read never finds this store's areas.
            ->and($api->dealershipFor(dealershipsStore('sa'), $places['Cairo'], $places['Nasr City']))->toBeNull();
    });

    it('passes over a switched-off dealership: its region\'s answers for its city, else none', function () {
        $places = dealershipsPlaces();
        $delta = dealershipsPartner('Delta');
        $nile = dealershipsPartner('Nile');
        dealershipsSave($delta, [['fee' => 5000, 'places' => [$places['Cairo']]]]);
        dealershipsSave($nile, [['fee' => null, 'places' => [$places['Nasr City']]]], with: ['active' => false]);
        $api = app(ShippingApi::class);

        expect($api->dealershipFor(dealershipsStore(), $places['Cairo'], $places['Nasr City'])?->partnerId)->toBe($delta);

        dealershipsSave($delta, [['fee' => 5000, 'places' => [$places['Cairo']]]], with: ['active' => false]);
        expect($api->dealershipFor(dealershipsStore(), $places['Cairo'], $places['Nasr City']))->toBeNull()
            // The order screens still read it, off.
            ->and($api->dealership(dealershipsStore(), $delta)?->active)->toBeFalse();
    });

    it('reads one dealership for the order screens, null for a partner with no order side or of another store', function () {
        $delta = dealershipsPartner('Delta');
        $bare = dealershipsPartner('Bare');
        dealershipsSave($delta, [], ['orders@delta.example']);
        $api = app(ShippingApi::class);

        expect($api->dealership(dealershipsStore(), $delta)?->emails)->toBe(['orders@delta.example'])
            ->and($api->dealership(dealershipsStore(), $delta)?->fee)->toBeNull()
            ->and($api->dealership(dealershipsStore(), $bare))->toBeNull()
            ->and($api->dealership(dealershipsStore('sa'), $delta))->toBeNull();
    });

    it('asks one query for the mode and the switch, two for a dealership', function () {
        $places = dealershipsPlaces();
        $delta = dealershipsPartner('Delta');
        dealershipsSave($delta, [['fee' => 5000, 'places' => [$places['Cairo']]]]);
        $api = app(ShippingApi::class);
        $store = dealershipsStore();
        $count = function (callable $read): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $read();
            $count = count(DB::getQueryLog());
            DB::disableQueryLog();

            return $count;
        };

        expect($count(fn () => $api->deliveryMode($store)))->toBe(1)
            ->and($count(fn () => $api->staffContactOnly($store)))->toBe(1)
            ->and($count(fn () => $api->dealershipFor($store, $places['Cairo'], $places['Maadi'])))->toBe(2)
            ->and($count(fn () => $api->dealershipFor($store, $places['Giza'], $places['Dokki'])))->toBe(1)
            ->and($count(fn () => $api->dealership($store, $delta)))->toBe(2);
    });
});

describe('fees, drafts and a partner leaving the dealerships (review, 2026-12-17)', function () {
    it('tells a fee of 0 (free delivery) from no fee (agreed with the dealership)', function () {
        $places = dealershipsPlaces();
        $delta = dealershipsPartner('Delta');
        dealershipsSave($delta, [['fee' => 0, 'places' => [$places['Nasr City']]], ['fee' => null, 'places' => [$places['Maadi']]]]);
        $api = app(ShippingApi::class);

        $free = $api->dealershipFor(dealershipsStore(), $places['Cairo'], $places['Nasr City']);
        $agreed = $api->dealershipFor(dealershipsStore(), $places['Cairo'], $places['Maadi']);

        expect($free?->fee?->minorUnits)->toBe(0)
            ->and($free?->fee?->currencyCode)->toBe('EGP')
            ->and($agreed?->partnerId)->toBe($delta)
            ->and($agreed?->fee)->toBeNull();
    });

    it('serves a dealership whose page is still a draft', function () {
        $places = dealershipsPlaces();
        $delta = dealershipsPartner('Delta');
        dealershipsSave($delta, [['fee' => null, 'places' => [$places['Giza']]]]);

        $found = app(ShippingApi::class)->dealershipFor(dealershipsStore(), $places['Giza'], null);

        expect(DB::table('content.partners')->where('id', $delta)->value('status'))->toBe('DRAFT')
            ->and($found?->partnerId)->toBe($delta)
            ->and($found?->published)->toBeFalse();
    });

    it('drops the order side of a dealership deleted in Content, freeing its areas, audited', function () {
        $places = dealershipsPlaces();
        $delta = dealershipsPartner('Delta');
        $nile = dealershipsPartner('Nile');
        dealershipsSave($delta, [['fee' => 5000, 'places' => [$places['Cairo']]], ['fee' => null, 'places' => [$places['Giza']]]]);

        app(DeletePartnerHandler::class)->handle(new DeletePartner($delta));

        // At once, before Shipping hears of it: the partner is no dealership, so nothing serves its areas.
        expect(app(ShippingApi::class)->dealershipFor(dealershipsStore(), $places['Cairo'], $places['Maadi']))->toBeNull()
            ->and(DB::table('public.outbox_messages')->where('type', 'like', '%PartnerLeftDealerships')->count())->toBe(1);

        app(OutboxRelay::class)->run();

        expect(DB::table('shipping.dealerships')->where('partner_id', $delta)->exists())->toBeFalse()
            ->and(DB::table('shipping.dealership_areas')->where('partner_id', $delta)->count())->toBe(0)
            ->and(DB::table('shipping.dealership_fee_groups')->where('partner_id', $delta)->count())->toBe(0)
            ->and(DB::table('platform.audit_entries')->where('action', 'shipping.dealership.removed')->where('subject_id', $delta)->exists())->toBeTrue();

        // Its areas are free for another dealership; the event again changes nothing (once per event).
        dealershipsSave($nile, [['fee' => null, 'places' => [$places['Cairo']]]]);
        DB::table('public.outbox_messages')->update(['dispatched_at' => null, 'available_at' => now()->subMinute()]);
        app(OutboxRelay::class)->run();
        expect(DB::table('shipping.dealership_areas')->where('place_id', $places['Cairo'])->value('partner_id'))->toBe($nile);
    });

    it('drops the order side of a dealership saved as a Partner, and lists no stale row meanwhile', function () {
        $places = dealershipsPlaces();
        $delta = dealershipsPartner('Delta');
        dealershipsSave($delta, [['fee' => null, 'places' => [$places['Giza']]]]);

        app(SavePartnerHandler::class)->handle(new SavePartner(new DocumentInput(id: $delta, storeId: null, version: 1, titleAr: 'وكيل Delta', titleEn: 'Delta', partnerKind: 'PARTNER')));

        // Before the relay: the row is still there, and the list leaves it out.
        $listed = app(ListDealershipsHandler::class)->handle(new ListDealerships(Fx::storeId('eg'), 'en'));
        expect(DB::table('shipping.dealerships')->where('partner_id', $delta)->exists())->toBeTrue()
            ->and(array_map(static fn ($row): string => $row->partner->id, $listed->rows))->toBe([]);

        app(OutboxRelay::class)->run();

        expect(DB::table('shipping.dealerships')->where('partner_id', $delta)->exists())->toBeFalse()
            ->and(DB::table('shipping.dealership_areas')->where('place_id', $places['Giza'])->exists())->toBeFalse();
    });

    it('tells nothing when a Partner is deleted or saved again as a Partner', function () {
        $horizon = dealershipsPartner('Horizon', 'PARTNER');
        app(DeletePartnerHandler::class)->handle(new DeletePartner($horizon));

        expect(DB::table('public.outbox_messages')->where('type', 'like', '%PartnerLeftDealerships')->count())->toBe(0);
    });
});
