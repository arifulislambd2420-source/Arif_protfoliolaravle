<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Customers are a separate table and a separate login guard from the admin team (users),
        // so a customer can never reach /admin whatever happens to a role value.
        Schema::create('customers', function (Blueprint $t) {
            $t->id();
            $t->string('name', 120);
            $t->string('email')->unique();
            $t->string('phone', 40)->nullable()->index();
            $t->string('whatsapp', 40)->nullable()->index();
            $t->string('password');
            $t->timestamp('email_verified_at')->nullable();
            $t->timestamp('whatsapp_verified_at')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamp('last_login_at')->nullable();
            $t->string('last_ip', 45)->nullable();
            $t->rememberToken();
            $t->timestamps();
        });

        // one-time codes: WhatsApp OTP, password reset
        Schema::create('customer_codes', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('customer_id')->index();
            $t->string('kind', 12);               // whatsapp | reset
            $t->string('code_hash');
            $t->timestamp('expires_at');
            $t->unsignedTinyInteger('attempts')->default(0);
            $t->timestamps();
        });

        Schema::table('form_submissions', function (Blueprint $t) {
            $t->unsignedBigInteger('customer_id')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('form_submissions', fn (Blueprint $t) => $t->dropColumn('customer_id'));
        Schema::dropIfExists('customer_codes');
        Schema::dropIfExists('customers');
    }
};
