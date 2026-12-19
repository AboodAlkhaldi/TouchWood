<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
| Dealerships mode (changes-2026-12.md §3.2, §3.3, §3.6; owner 2026-12-17; shipping.md §1.8).
|
| `delivery_modes`: a store's way of delivering - CARRIERS (no row reads as this) or DEALERSHIPS - and "Dealership orders:
| staff contact only", set On when the store turns dealerships on (R3-3). Both Super Admin only (`shipping.mode.manage`).
|
| `dealerships`: a dealership's order side, keyed by Content's partner id - a plain value, no key into Content's tables
| (modules meet through their Public reads): its order emails (1-3, lower-cased, unique within it), the language of its
| emails, on/off, internal notes. `version` is what a save sends back, so two staff never write over each other.
|
| `dealership_fee_groups`: one delivery fee per group, one group per amount per dealership, as carriers' price groups;
| the amount beside its currency. `dealership_areas`: the places it serves - Platform's regions (governorates) and cities
| - each belonging to **one** dealership of the store (unique (store, place), Q18 (a)); in a fee group, or in none: the
| fee is then agreed with the dealership (R2-6 (a)). An area's group is its own dealership's (a composite key).
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipping.delivery_modes', function (Blueprint $table) {
            $table->ulid('store_id');
            $table->string('mode', 16);
            $table->boolean('staff_contact_only');
            $table->ulid('updated_by')->nullable();
            $table->timestampTz('updated_at');

            $table->primary('store_id', 'delivery_modes_pkey');
            $table->foreign('store_id', 'delivery_modes_store')->references('id')->on('platform.stores')->restrictOnDelete();
        });

        DB::statement("ALTER TABLE shipping.delivery_modes ADD CONSTRAINT delivery_modes_mode CHECK (mode IN ('CARRIERS', 'DEALERSHIPS'))");

        Schema::create('shipping.dealerships', function (Blueprint $table) {
            $table->ulid('partner_id');
            $table->ulid('store_id');
            $table->jsonb('emails');
            $table->char('email_locale', 2);
            $table->boolean('active');
            $table->string('notes', 1000)->nullable();
            $table->integer('version');
            $table->ulid('created_by')->nullable();
            $table->ulid('updated_by')->nullable();
            $table->timestampTz('created_at');
            $table->timestampTz('updated_at');

            $table->primary('partner_id', 'dealerships_pkey');
            $table->foreign('store_id', 'dealerships_store')->references('id')->on('platform.stores')->restrictOnDelete();
            $table->unique(['partner_id', 'store_id'], 'dealerships_partner_store');
            $table->index('store_id', 'dealerships_by_store');
        });

        DB::statement(<<<'SQL'
            ALTER TABLE shipping.dealerships
                ADD CONSTRAINT dealerships_emails CHECK (jsonb_typeof(emails) = 'array' AND jsonb_array_length(emails) BETWEEN 1 AND 3),
                ADD CONSTRAINT dealerships_email_locale CHECK (email_locale IN ('ar', 'en')),
                ADD CONSTRAINT dealerships_version CHECK (version >= 1)
            SQL);

        Schema::create('shipping.dealership_fee_groups', function (Blueprint $table) {
            $table->ulid('id');
            $table->ulid('partner_id');
            $table->ulid('store_id');
            $table->bigInteger('amount_minor');
            $table->char('currency_code', 3);

            $table->primary('id', 'dealership_fee_groups_pkey');
            $table->foreign('partner_id', 'dealership_fee_groups_dealership')->references('partner_id')->on('shipping.dealerships')->cascadeOnDelete();
            $table->unique(['partner_id', 'amount_minor'], 'dealership_fee_groups_one_per_amount');
            $table->unique(['id', 'partner_id'], 'dealership_fee_groups_id_partner');
        });

        DB::statement(<<<'SQL'
            ALTER TABLE shipping.dealership_fee_groups
                ADD CONSTRAINT dealership_fee_groups_amount CHECK (amount_minor BETWEEN 0 AND 100000000),
                ADD CONSTRAINT dealership_fee_groups_currency CHECK (currency_code ~ '^[A-Z]{3}$')
            SQL);

        Schema::create('shipping.dealership_areas', function (Blueprint $table) {
            $table->id();
            $table->ulid('store_id');
            $table->ulid('partner_id');
            $table->ulid('place_id');
            $table->ulid('fee_group_id')->nullable();

            $table->foreign(['partner_id', 'store_id'], 'dealership_areas_dealership')->references(['partner_id', 'store_id'])->on('shipping.dealerships')->cascadeOnDelete();
            $table->foreign(['fee_group_id', 'partner_id'], 'dealership_areas_fee_group')->references(['id', 'partner_id'])->on('shipping.dealership_fee_groups')->cascadeOnDelete();
            $table->foreign('place_id', 'dealership_areas_place')->references('id')->on('platform.places')->restrictOnDelete();
            $table->unique(['store_id', 'place_id'], 'dealership_areas_one_per_place');
            $table->index('partner_id', 'dealership_areas_by_dealership');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shipping.dealership_areas');
        Schema::dropIfExists('shipping.dealership_fee_groups');
        Schema::dropIfExists('shipping.dealerships');
        Schema::dropIfExists('shipping.delivery_modes');
    }
};
