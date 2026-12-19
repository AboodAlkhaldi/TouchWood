<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/*
| The dealership's emails (ops.md §1.12, §1.6 S11, §5; changes-2026-12.md §3.5, owner 2026-12-17):
| - ops.sent_messages takes a third kind of recipient, a store's dealership: `partner_id` (Content's partner id as a plain
|   value, no key into Content's tables) and `to_address`, the dealership's order email the message went to - a business
|   address the store's staff set, never a customer's. Only the dealership kinds (D1-D3) have them, always with a store,
|   and never with a customer or a staff member. Kept as every sent message is (twelve months, PruneOpsLog);
| - the kinds D1-D3 (email only, so never in ops.inbox_entries), and S11, a staff kind with bell and email.
| Each CHECK is the last line: SentMessage and MessageKind refuse the value first.
*/

return new class extends Migration
{
    private const string CUSTOMER_KINDS = <<<'SQL'
        'order_taken', 'order_approved', 'order_rejected', 'order_shipped', 'order_delivered',
        'order_cancelled', 'order_changed', 'order_came_back', 'return_accepted', 'return_refused',
        'return_received', 'return_completed', 'refund_sent', 'payment_received', 'pay_remaining',
        'points_earned', 'points_changed_by_hand', 'points_expiring', 'coupon_assigned',
        'question_answered', 'review_not_published', 'question_not_published'
        SQL;

    private const string STAFF_KINDS = <<<'SQL'
        'new_order', 'company_application', 'low_stock', 'sync_problems', 'gateway_key_expiring',
        'gateway_key_rejected', 'transfer_overdue', 'payment_not_accepted', 'campaign_expiring',
        'return_requested', 'late_payment_refund_due'
        SQL;

    private const string BELL_ONLY = "'security_email_failed', 'security_sms_failed', 'queued_email_refused'";

    private const string OTHERS = "'offer_notice', 'staff_message', 'newsletter_confirmation', 'auto_reply'";

    private const string DEALERSHIP_KINDS = "'dealership_new_order', 'dealership_cancelled', 'dealership_changed'";

    public function up(): void
    {
        $customer = self::CUSTOMER_KINDS;
        $staff = self::STAFF_KINDS.", 'dealership_email_failed'";
        $bellOnly = self::BELL_ONLY;
        $others = self::OTHERS;
        $dealership = self::DEALERSHIP_KINDS;

        DB::statement(<<<SQL
            ALTER TABLE ops.sent_messages
                ADD COLUMN partner_id char(26) NULL,
                ADD COLUMN to_address varchar(254) NULL,
                DROP CONSTRAINT sent_messages_kind,
                DROP CONSTRAINT sent_messages_person,
                ADD CONSTRAINT sent_messages_kind CHECK (kind IN ({$customer}, 'security', {$staff}, {$others}, {$dealership})),
                ADD CONSTRAINT sent_messages_person CHECK (num_nonnulls(customer_id, staff_id, partner_id) <= 1),
                ADD CONSTRAINT sent_messages_dealership CHECK (
                    (kind IN ({$dealership})) = (partner_id IS NOT NULL)
                    AND (partner_id IS NULL) = (to_address IS NULL)
                    AND (partner_id IS NULL OR (store_id IS NOT NULL AND partner_id ~ '^[0-9a-z]{26}$'))
                    AND (to_address IS NULL OR char_length(to_address) BETWEEN 3 AND 254)
                )
            SQL);

        DB::statement(<<<SQL
            ALTER TABLE ops.inbox_entries
                DROP CONSTRAINT inbox_entries_kind,
                DROP CONSTRAINT inbox_entries_kind_person,
                ADD CONSTRAINT inbox_entries_kind CHECK (kind IN ({$customer}, {$staff}, {$bellOnly}, 'offer_notice', 'staff_message')),
                ADD CONSTRAINT inbox_entries_kind_person CHECK ((kind IN ({$staff}, {$bellOnly})) = (staff_id IS NOT NULL))
            SQL);
    }

    public function down(): void
    {
        $customer = self::CUSTOMER_KINDS;
        $staff = self::STAFF_KINDS;
        $bellOnly = self::BELL_ONLY;
        $others = self::OTHERS;

        DB::statement("DELETE FROM ops.inbox_entries WHERE kind = 'dealership_email_failed'");
        DB::statement("DELETE FROM ops.sent_messages WHERE kind IN ('dealership_email_failed', ".self::DEALERSHIP_KINDS.')');

        DB::statement(<<<SQL
            ALTER TABLE ops.sent_messages
                DROP CONSTRAINT sent_messages_dealership,
                DROP CONSTRAINT sent_messages_kind,
                DROP CONSTRAINT sent_messages_person,
                DROP COLUMN partner_id,
                DROP COLUMN to_address,
                ADD CONSTRAINT sent_messages_kind CHECK (kind IN ({$customer}, 'security', {$staff}, {$others})),
                ADD CONSTRAINT sent_messages_person CHECK (num_nonnulls(customer_id, staff_id) <= 1)
            SQL);

        DB::statement(<<<SQL
            ALTER TABLE ops.inbox_entries
                DROP CONSTRAINT inbox_entries_kind,
                DROP CONSTRAINT inbox_entries_kind_person,
                ADD CONSTRAINT inbox_entries_kind CHECK (kind IN ({$customer}, {$staff}, {$bellOnly}, 'offer_notice', 'staff_message')),
                ADD CONSTRAINT inbox_entries_kind_person CHECK ((kind IN ({$staff}, {$bellOnly})) = (staff_id IS NOT NULL))
            SQL);
    }
};
