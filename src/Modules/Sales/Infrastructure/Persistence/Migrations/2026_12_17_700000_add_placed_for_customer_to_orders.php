<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/*
| Staff place an order for a customer (changes-2026-12.md §4.3, owner 2026-12-17; picks P27, P28):
|
| - the order keeps who placed it (`placed_by`, a staff member) and their note (`placed_note`, 1-500 characters, required
|   with it: P27), together or neither - a customer's own order has neither;
| - the terms the order keeps stay in the accepted-terms columns (2026_11_20_300000), with **who confirmed them by phone**
|   (`terms_confirmed_by`): only on an order staff placed (P28);
| - the quote staff build for the customer keeps who built it (`quotes.staff_id`): the customer's own checkout never
|   reuses or places it, and staff place only their own.
|
| Staff ids as the order's other staff columns (`decided_by`): ULIDs keyed to access.staff_users, never deleted under it.
*/

return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            ALTER TABLE sales.orders
                ADD COLUMN placed_by char(26) NULL,
                ADD COLUMN placed_note varchar(500) NULL,
                ADD COLUMN terms_confirmed_by char(26) NULL,
                ADD CONSTRAINT orders_placed_by FOREIGN KEY (placed_by) REFERENCES access.staff_users (id) ON DELETE RESTRICT,
                ADD CONSTRAINT orders_terms_confirmed_by FOREIGN KEY (terms_confirmed_by) REFERENCES access.staff_users (id) ON DELETE RESTRICT,
                ADD CONSTRAINT orders_placed_together CHECK (num_nonnulls(placed_by, placed_note) IN (0, 2)),
                ADD CONSTRAINT orders_placed_note CHECK (char_length(btrim(placed_note)) BETWEEN 1 AND 500),
                ADD CONSTRAINT orders_terms_confirmed CHECK (terms_confirmed_by IS NULL OR (placed_by IS NOT NULL AND terms_policy_id IS NOT NULL))
            SQL);

        DB::statement('CREATE INDEX orders_placed_by ON sales.orders (placed_by) WHERE placed_by IS NOT NULL');

        DB::statement(<<<'SQL'
            ALTER TABLE sales.quotes
                ADD COLUMN staff_id char(26) NULL,
                ADD CONSTRAINT quotes_staff FOREIGN KEY (staff_id) REFERENCES access.staff_users (id) ON DELETE CASCADE
            SQL);
    }

    public function down(): void
    {
        if (DB::table('sales.orders')->whereNotNull('placed_by')->exists()) {
            throw new RuntimeException('Orders were placed by staff since: who placed them cannot go back.');
        }

        DB::statement('ALTER TABLE sales.quotes DROP COLUMN staff_id');
        DB::statement('DROP INDEX sales.orders_placed_by');
        DB::statement(<<<'SQL'
            ALTER TABLE sales.orders
                DROP COLUMN placed_by,
                DROP COLUMN placed_note,
                DROP COLUMN terms_confirmed_by
            SQL);
    }
};
