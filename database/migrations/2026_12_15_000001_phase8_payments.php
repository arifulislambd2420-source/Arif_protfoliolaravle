<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('form_submissions', function (Blueprint $t) {
            $t->string('payment_status', 20)->nullable()->index();   // pending | paid | failed | cancelled
            $t->string('payment_method', 30)->nullable();            // bkash | nagad | rocket | bank | whatsapp | sslcommerz | aamarpay
            $t->decimal('payment_amount', 12, 2)->nullable();
            $t->string('payment_sender', 40)->nullable();            // the number the customer paid from
            $t->string('payment_ref', 120)->nullable();              // transaction ID
            $t->string('gateway_tran', 60)->nullable();              // id we sent to the online gateway
            $t->string('pay_token', 48)->nullable()->unique();       // secret in the customer's payment link
            $t->timestamp('paid_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('form_submissions', function (Blueprint $t) {
            $t->dropColumn(['payment_status', 'payment_method', 'payment_amount', 'payment_sender', 'payment_ref', 'gateway_tran', 'pay_token', 'paid_at']);
        });
    }
};