<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/*
| Money in a dealerships store (changes-2026-12.md §3.6, owner 2026-12-17; R2-10 (a), R2-11 (a)): on an order whose money
| goes to its dealership (`money_to = DEALERSHIP`), "Paid to the dealership" is a payment and "Refund through the
| dealership" a refund of the way `DEALERSHIP` - so each settles what is due, or what the order holds, as any record does,
| for every rule that reads paid and due, while every read of the money we received tells it apart by its way. Sales
| allows the way only on such an order, and only it there (`MoneyRecording`).
|
| The way is tied to the order's `money_to` by MoneyRecording, not by a CHECK: a CHECK cannot read the order's row.
*/

return new class extends Migration
{
    public function up(): void
    {
        foreach (['payments', 'refunds'] as $table) {
            DB::statement("ALTER TABLE sales.{$table} DROP CONSTRAINT {$table}_way");
            DB::statement("ALTER TABLE sales.{$table} ADD CONSTRAINT {$table}_way CHECK (way IN ('BANK_TRANSFER', 'ONLINE', 'OTHER', 'DEALERSHIP'))");
        }
    }

    public function down(): void
    {
        foreach (['payments', 'refunds'] as $table) {
            if (DB::table("sales.{$table}")->where('way', 'DEALERSHIP')->exists()) {
                throw new RuntimeException("Money was recorded through a dealership since: sales.{$table} keeps the way.");
            }
        }

        foreach (['payments', 'refunds'] as $table) {
            DB::statement("ALTER TABLE sales.{$table} DROP CONSTRAINT {$table}_way");
            DB::statement("ALTER TABLE sales.{$table} ADD CONSTRAINT {$table}_way CHECK (way IN ('BANK_TRANSFER', 'ONLINE', 'OTHER'))");
        }
    }
};
