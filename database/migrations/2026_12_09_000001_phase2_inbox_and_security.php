<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ---- leads (form submissions become a pipeline) ----
        Schema::table('form_submissions', function (Blueprint $t) {
            $t->string('status', 12)->default('new')->index();   // new | contacted | qualified | converted | closed | spam
            $t->string('name')->nullable();
            $t->string('email')->nullable()->index();
            $t->string('phone', 60)->nullable()->index();
            $t->string('service')->nullable();
            $t->string('source', 100)->nullable();                // utm_source / referrer host / direct
            $t->string('medium', 100)->nullable();
            $t->string('campaign', 150)->nullable();
            $t->string('referrer', 500)->nullable();
            $t->string('spam_reason')->nullable();
            $t->unsignedInteger('duplicates')->default(0);
            $t->timestamp('follow_up_at')->nullable()->index();
            $t->timestamp('contacted_at')->nullable();
            $t->unsignedBigInteger('assigned_to')->nullable()->index();
            $t->timestamp('seen_at')->nullable();
        });

        Schema::create('lead_notes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('submission_id')->constrained('form_submissions')->cascadeOnDelete();
            $t->unsignedBigInteger('user_id')->nullable();
            $t->string('type', 10)->default('note');             // note | status | system
            $t->text('body');
            $t->timestamps();
        });

        Schema::create('blocklist', function (Blueprint $t) {
            $t->id();
            $t->string('type', 10);                               // email | domain | ip | keyword
            $t->string('value');
            $t->string('note')->nullable();
            $t->unsignedInteger('hits')->default(0);
            $t->timestamps();
            $t->unique(['type', 'value']);
        });

        // ---- admins: roles + 2FA ----
        Schema::table('users', function (Blueprint $t) {
            $t->string('role', 20)->default('editor');
            $t->boolean('is_active')->default(true);
            $t->text('two_factor_secret')->nullable();
            $t->text('two_factor_recovery')->nullable();
            $t->timestamp('two_factor_confirmed_at')->nullable();
            $t->timestamp('last_login_at')->nullable();
            $t->string('last_login_ip', 45)->nullable();
        });
        DB::table('users')->update(['role' => 'super_admin']); // everyone who existed before roles is the owner

        // ---- activity log ----
        Schema::create('activity_logs', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('user_id')->nullable()->index();
            $t->string('user_name')->nullable();
            $t->string('action', 40)->index();                    // e.g. auth.login, content.update, lead.status
            $t->string('subject')->nullable();
            $t->json('details')->nullable();
            $t->string('ip', 45)->nullable();
            $t->string('user_agent', 255)->nullable();
            $t->timestamp('created_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
        Schema::table('users', function (Blueprint $t) {
            $t->dropColumn(['role', 'is_active', 'two_factor_secret', 'two_factor_recovery', 'two_factor_confirmed_at', 'last_login_at', 'last_login_ip']);
        });
        Schema::dropIfExists('blocklist');
        Schema::dropIfExists('lead_notes');
        Schema::table('form_submissions', function (Blueprint $t) {
            $t->dropColumn(['status', 'name', 'email', 'phone', 'service', 'source', 'medium', 'campaign', 'referrer', 'spam_reason', 'duplicates', 'follow_up_at', 'contacted_at', 'assigned_to', 'seen_at']);
        });
    }
};
