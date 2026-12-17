<?php

declare(strict_types=1);

namespace Tests\Modules\Sales\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Shipping\Application\Command\SaveDealership\SaveDealership;
use Modules\Shipping\Application\Command\SaveDealership\SaveDealershipHandler;
use Modules\Shipping\Application\Command\SetDeliveryMode\SetDeliveryMode;
use Modules\Shipping\Application\Command\SetDeliveryMode\SetDeliveryModeHandler;
use Modules\Shipping\Application\Command\SetStaffContactOnly\SetStaffContactOnly;
use Modules\Shipping\Application\Command\SetStaffContactOnly\SetStaffContactOnlyHandler;
use Tests\Modules\Access\Support\AccessFixtures as Fx;

/**
 * A store delivering by dealerships, for the tests of its money (changes-2026-12.md §3.6, §3.8): a dealership partner, its
 * order side serving the test region, the store's mode and "staff contact only", and an order placed there.
 */
final class DealershipFixtures
{
    /** A partner of kind Dealership of the store, a draft as its editor leaves one; its id. */
    public static function partner(string $nameEn, string $code = 'sa'): string
    {
        $id = strtolower((string) Str::ulid());
        $store = Fx::storeId($code);
        $now = now();

        DB::table('content.partners')->insert(['id' => $id, 'store_id' => $store, 'kind' => 'DEALERSHIP', 'status' => 'DRAFT', 'phones' => json_encode(['+966500000001']), 'created_at' => $now, 'updated_at' => $now]);
        DB::table('content.partner_translations')->insert([
            ['partner_id' => $id, 'locale' => 'ar', 'store_id' => $store, 'title' => "وكيل {$nameEn}", 'slug' => "ar-{$id}", 'body' => json_encode(['blocks' => []])],
            ['partner_id' => $id, 'locale' => 'en', 'store_id' => $store, 'title' => $nameEn, 'slug' => "en-{$id}", 'body' => json_encode(['blocks' => []])],
        ]);

        return $id;
    }

    /**
     * The partner's order side serving these places at this fee.
     *
     * @param  list<string>  $places
     */
    public static function serve(string $partner, array $places, ?int $fee = 25_00, string $code = 'sa'): void
    {
        CheckoutFixtures::asSuperAdmin(function () use ($partner, $places, $fee, $code): void {
            $version = (int) (DB::table('shipping.dealerships')->where('partner_id', $partner)->value('version') ?? 0);
            app(SaveDealershipHandler::class)->handle(new SaveDealership(Fx::storeId($code), $partner, $version, ['orders@dealer.example'], 'ar', true, null, [['fee' => $fee, 'places' => $places]]));
        });
    }

    /** The store turned to `DEALERSHIPS` or `CARRIERS`; turned to dealerships, "staff contact only" starts On (R3-3 (a)). */
    public static function mode(string $mode, string $code = 'sa'): void
    {
        CheckoutFixtures::asSuperAdmin(fn () => app(SetDeliveryModeHandler::class)->handle(new SetDeliveryMode(Fx::storeId($code), $mode)));
    }

    public static function staffOnly(bool $on, string $code = 'sa'): void
    {
        CheckoutFixtures::asSuperAdmin(fn () => app(SetStaffContactOnlyHandler::class)->handle(new SetStaffContactOnly(Fx::storeId($code), $on)));
    }

    /**
     * An order placed now in the store, as it delivers now - by a dealership of the test region when it delivers by
     * dealerships and `$partner` serves it - acting as its customer meanwhile.
     *
     * @return array{order: string, number: string, customer: string, variants: list<string>, product: string}
     */
    public static function order(string $code = 'sa'): array
    {
        $ready = CheckoutFixtures::ready(storeCode: $code);
        $placed = CheckoutFixtures::place(CheckoutFixtures::start($ready['address'], storeCode: $code)->id, $code);

        return ['order' => $placed->id, 'number' => $placed->number, 'customer' => $ready['customer'], 'variants' => $ready['variants'], 'product' => $ready['product']];
    }

    /** The test region of the store's country (CheckoutFixtures::serve). */
    public static function region(string $code = 'sa'): string
    {
        return CheckoutFixtures::serve($code, 0)['region'];
    }

    /**
     * A carriers order (the money comes to us) placed before the store turned to dealerships, then a dealership order of
     * a dealership serving the test region (the money goes to it, "staff contact only" On).
     *
     * @return array{site: array{order: string, number: string, customer: string, variants: list<string>, product: string}, dealership: array{order: string, number: string, customer: string, variants: list<string>, product: string}, partner: string}
     */
    public static function mixed(string $code = 'sa'): array
    {
        $site = self::order($code);
        self::mode('DEALERSHIPS', $code);
        $partner = self::partner('City Motors', $code);
        self::serve($partner, [self::region($code)], 25_00, $code);
        $dealership = self::order($code);

        return ['site' => $site, 'dealership' => $dealership, 'partner' => $partner];
    }
}
