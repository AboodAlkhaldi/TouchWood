<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/*
| A ninth notification topic, Dealership emails (access.md amendment 104; ops.md §1.6 S11; changes-2026-12.md §3.5 #5,
| pick P12): a dealership's order email could not be sent, so staff send it the order's PDF by hand. Nobody's choice is
| written for it: a topic with no row reads as its default - in the panel on, email off.
|
| Undone, the choices made for it go with the topic.
*/

return new class extends Migration
{
    private const string BEFORE = "'NEW_ORDERS', 'COMPANY_APPLICATIONS', 'LOW_STOCK', 'CAMPAIGN_EXPIRY', 'SYNC_PROBLEMS', 'PAYMENT_PROBLEMS', 'RETURNS', 'PAYMENTS_TO_CHECK'";

    public function up(): void
    {
        DB::statement('ALTER TABLE access.staff_notification_preferences DROP CONSTRAINT staff_notification_preferences_topic');
        DB::statement('ALTER TABLE access.staff_notification_preferences ADD CONSTRAINT staff_notification_preferences_topic CHECK (topic IN ('.self::BEFORE.", 'DEALERSHIP_EMAILS'))");
    }

    public function down(): void
    {
        DB::table('access.staff_notification_preferences')->where('topic', 'DEALERSHIP_EMAILS')->delete();
        DB::statement('ALTER TABLE access.staff_notification_preferences DROP CONSTRAINT staff_notification_preferences_topic');
        DB::statement('ALTER TABLE access.staff_notification_preferences ADD CONSTRAINT staff_notification_preferences_topic CHECK (topic IN ('.self::BEFORE.'))');
    }
};
