<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Meta lead-funnel events: remember the visitor's Facebook cookies on the lead, and which funnel events were already sent. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('form_submissions', function (Blueprint $t) {
            $t->string('fbp', 120)->nullable();
            $t->string('fbc', 255)->nullable();
            $t->text('events_sent')->nullable();      // json: {"stage_qualified": "2026-12-09 10:00:00", ...}
        });
    }

    public function down(): void
    {
        Schema::table('form_submissions', fn (Blueprint $t) => $t->dropColumn(['fbp', 'fbc', 'events_sent']));
    }
};
