<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Per-post / per-course SEO extras: hide from search engines, and a canonical address. */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['posts', 'courses'] as $table) {
            Schema::table($table, function (Blueprint $t) use ($table) {
                if (! Schema::hasColumn($table, 'noindex')) {
                    $t->boolean('noindex')->nullable()->default(false);
                }
                if (! Schema::hasColumn($table, 'canonical_url')) {
                    $t->string('canonical_url', 255)->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        foreach (['posts', 'courses'] as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->dropColumn(['noindex', 'canonical_url']);
            });
        }
    }
};
