<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('redirects', function (Blueprint $t) {
            $t->id();
            $t->string('from_path', 190)->unique();   // always starts with "/", lower-case, no query string
            $t->string('to_url', 500);                // "/new-path" or a full https:// address
            $t->unsignedSmallInteger('code')->default(301);
            $t->boolean('is_active')->default(true);
            $t->string('note')->nullable();
            $t->boolean('auto')->default(false);      // made by the system when a slug changed
            $t->unsignedInteger('hits')->default(0);
            $t->timestamp('last_hit_at')->nullable();
            $t->timestamps();
        });

        // pages visitors asked for that do not exist — the raw material for new redirects
        Schema::create('not_found_logs', function (Blueprint $t) {
            $t->id();
            $t->string('path', 190)->unique();
            $t->unsignedInteger('hits')->default(1);
            $t->string('referrer', 300)->nullable();
            $t->timestamp('last_seen_at')->nullable()->index();
            $t->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('not_found_logs');
        Schema::dropIfExists('redirects');
    }
};
