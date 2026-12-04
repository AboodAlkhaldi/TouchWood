<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/*
| A customer's phone may be saved before it is confirmed (owner, 2026-12-03, access.md amendment 103): while codes
| cannot be sent, the owner's switch keeps a number typed on the Phone tab, marked not confirmed. No row changes here.
|
| - The pairing "a phone exactly when it is confirmed" becomes "a confirmed date needs a phone".
| - A number is unique among confirmed phones only, so a number somebody typed but never confirmed cannot keep its
|   owner from confirming it.
|
| Going down restores both, and fails if a not-confirmed number is still saved: it is cleared first, by hand, on
| purpose - a migration never throws away a number a customer gave.
*/

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE access.customers DROP CONSTRAINT customers_phone_verified_together');
        DB::statement('ALTER TABLE access.customers ADD CONSTRAINT customers_phone_verified_needs_phone CHECK (phone_verified_at IS NULL OR phone IS NOT NULL)');
        DB::statement('DROP INDEX access.customers_phone_unique');
        DB::statement('CREATE UNIQUE INDEX customers_phone_unique ON access.customers (phone) WHERE phone_verified_at IS NOT NULL');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX access.customers_phone_unique');
        DB::statement('CREATE UNIQUE INDEX customers_phone_unique ON access.customers (phone) WHERE phone IS NOT NULL');
        DB::statement('ALTER TABLE access.customers DROP CONSTRAINT customers_phone_verified_needs_phone');
        DB::statement('ALTER TABLE access.customers ADD CONSTRAINT customers_phone_verified_together CHECK ((phone IS NULL) = (phone_verified_at IS NULL))');
    }
};
