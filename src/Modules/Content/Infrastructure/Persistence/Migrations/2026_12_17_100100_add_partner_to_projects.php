<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| changes-2026-12.md §2.4 (owner, Q17 (b)), content.md §1.13b: a project may pick one of its store's partners, optional;
| its "With <client>" chip then opens the partner's page while that is published. The project's own client fields stay.
| A partner is deleted only as a draft; a project naming it then names none (SET NULL), as no page would answer.
*/

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('content.projects', function (Blueprint $table) {
            $table->ulid('partner_id')->nullable();
            $table->foreign('partner_id', 'projects_partner')->references('id')->on('content.partners')->nullOnDelete();
            $table->index('partner_id', 'projects_partner_idx');
        });
    }

    public function down(): void
    {
        Schema::table('content.projects', function (Blueprint $table) {
            $table->dropIndex('projects_partner_idx');
            $table->dropForeign('projects_partner');
            $table->dropColumn('partner_id');
        });
    }
};
