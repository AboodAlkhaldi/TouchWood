<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/*
| Dealerships mode on the order (changes-2026-12.md §3.4, §3.6, §3.7; picks P13, P25; owner 2026-12-17): how the order is
| delivered - by Carriers, or by a Dealership of the store - fixed at placing; the dealership it goes through, Content's
| partner id as a plain value (no key into Content's tables) with its names and phones as they were when it was chosen;
| whether its fee is left to the dealership ("agreed", outside the order: no fee in the total); and who receives the
| order's money (`money_to`), fixed at placing from "Dealership orders: staff contact only". An order placed where no
| dealership serves the area has no dealership until staff assign one; it keeps its `money_to` all the same.
|
| A dealership order has no carrier: handed to the dealership, it is SHIPPED with the dealership's names in the carrier's
| name columns, no carrier id and no tracking. Orders placed before are CARRIERS and STORE.
*/

return new class extends Migration
{
    /** The history's kinds as 2026_11_03_100000 left them. */
    private const array HISTORY_KINDS = [
        'PLACED', 'APPROVED', 'REJECTED', 'CANCELLED', 'EDITED', 'SHORT_FLAGGED', 'SHORT_CLEARED',
        'TICKED_REDUCED', 'SHIP_UNPAID_ALLOWED', 'SHIPPED', 'DELIVERED', 'CAME_BACK',
        'PAYMENT_RECORDED', 'REFUND_RECORDED', 'MONEY_VOIDED', 'TRANSFER_DOCUMENT_UPLOADED',
        'RETURN_REQUESTED', 'RETURN_WITHDRAWN', 'RETURN_ACCEPTED', 'RETURN_REFUSED', 'RETURN_RECEIVED',
        'RETURN_CLOSED', 'RETURN_COMPLETED', 'SHIPMENT_CORRECTED', 'PAYMENT_REQUESTED', 'PAYMENT_REQUEST_WITHDRAWN',
    ];

    /** Staff assigning or changing the dealership, and handing the order to it (§3.7). */
    private const array ADDED = ['DEALERSHIP_ASSIGNED', 'HANDED_TO_DEALERSHIP'];

    public function up(): void
    {
        DB::statement(<<<'SQL'
            ALTER TABLE sales.orders
                ADD COLUMN delivery_mode varchar(11) NOT NULL DEFAULT 'CARRIERS',
                ADD COLUMN dealership_partner_id char(26) NULL,
                ADD COLUMN dealership_name_ar varchar(100) NULL,
                ADD COLUMN dealership_name_en varchar(100) NULL,
                ADD COLUMN dealership_phones jsonb NULL,
                ADD COLUMN dealership_fee_agreed boolean NOT NULL DEFAULT false,
                ADD COLUMN money_to varchar(10) NOT NULL DEFAULT 'STORE'
            SQL);

        DB::statement(<<<'SQL'
            ALTER TABLE sales.orders
                ADD CONSTRAINT orders_delivery_mode CHECK (delivery_mode IN ('CARRIERS', 'DEALERSHIPS')),
                ADD CONSTRAINT orders_money_to CHECK (money_to IN ('STORE', 'DEALERSHIP') AND (money_to = 'STORE' OR delivery_mode = 'DEALERSHIPS')),
                ADD CONSTRAINT orders_dealership_together CHECK (num_nonnulls(dealership_partner_id, dealership_name_ar, dealership_name_en, dealership_phones) IN (0, 4)),
                ADD CONSTRAINT orders_dealership_mode CHECK (delivery_mode = 'DEALERSHIPS' OR (dealership_partner_id IS NULL AND NOT dealership_fee_agreed)),
                ADD CONSTRAINT orders_dealership_names CHECK (char_length(btrim(dealership_name_ar)) >= 1 AND char_length(btrim(dealership_name_en)) >= 1),
                ADD CONSTRAINT orders_dealership_phones CHECK (jsonb_typeof(dealership_phones) = 'array' AND jsonb_array_length(dealership_phones) <= 3),
                ADD CONSTRAINT orders_dealership_fee_agreed CHECK (NOT dealership_fee_agreed OR (shipping_fee_minor = 0 AND NOT shipping_fee_pending)),
                ADD CONSTRAINT orders_dealership_no_carrier CHECK (delivery_mode = 'CARRIERS' OR (ordered_carrier_id IS NULL AND carrier_id IS NULL AND tracking_number IS NULL AND tracking_link IS NULL)),
                ADD CONSTRAINT orders_dealership_handed CHECK (delivery_mode = 'CARRIERS' OR shipment_status = 'NOT_SHIPPED' OR dealership_partner_id IS NOT NULL)
            SQL);

        // "Delivery to be arranged": the orders list's filter (§3.4 #4).
        DB::statement("CREATE INDEX orders_to_arrange ON sales.orders (store_id) WHERE delivery_mode = 'DEALERSHIPS' AND dealership_partner_id IS NULL");

        self::historyKinds([...self::HISTORY_KINDS, ...self::ADDED]);
    }

    public function down(): void
    {
        if (DB::table('sales.orders')->where('delivery_mode', 'DEALERSHIPS')->exists()) {
            throw new RuntimeException('Dealership orders were placed since: their delivery cannot go back.');
        }

        // History is kept: with such a row the wider list stays.
        if (! DB::table('sales.order_history')->whereIn('kind', self::ADDED)->exists()) {
            self::historyKinds(self::HISTORY_KINDS);
        }

        DB::statement('DROP INDEX sales.orders_to_arrange');
        DB::statement(<<<'SQL'
            ALTER TABLE sales.orders
                DROP COLUMN delivery_mode,
                DROP COLUMN dealership_partner_id,
                DROP COLUMN dealership_name_ar,
                DROP COLUMN dealership_name_en,
                DROP COLUMN dealership_phones,
                DROP COLUMN dealership_fee_agreed,
                DROP COLUMN money_to
            SQL);
    }

    /** @param  list<string>  $kinds */
    private static function historyKinds(array $kinds): void
    {
        DB::statement('ALTER TABLE sales.order_history DROP CONSTRAINT order_history_kind');
        DB::statement("ALTER TABLE sales.order_history ADD CONSTRAINT order_history_kind CHECK (kind IN ('".implode("', '", $kinds)."'))");
    }
};
