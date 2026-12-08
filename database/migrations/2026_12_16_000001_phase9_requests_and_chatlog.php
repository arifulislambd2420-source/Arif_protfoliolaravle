<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * - Service requests: every order (service / course enrollment / digital product) gets a kind and a fulfilment status
 * - Chat log: unread marker + who replied (admin replies are stored in the same chat_messages table)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('form_submissions', function (Blueprint $t) {
            $t->string('order_kind', 12)->nullable()->index();      // service | course | product
            $t->string('fulfil_status', 16)->nullable()->index();   // pending | in_progress | completed | cancelled
            $t->timestamp('purchase_sent_at')->nullable();          // the Purchase event is sent only once
        });
        Schema::table('chat_messages', function (Blueprint $t) {
            $t->timestamp('seen_at')->nullable();                   // when an admin opened it
            $t->string('admin_name', 80)->nullable();               // for role = admin
            $t->boolean('needs_human')->default(false);            // the bot could not answer this one
        });

        // orders that already exist become "service / pending" (or completed if already converted)
        $form = DB::table('forms')->where('slug', 'order')->value('id');
        if ($form) {
            DB::table('form_submissions')->where('form_id', $form)->where('status', '!=', 'spam')->update(['order_kind' => 'service', 'fulfil_status' => 'pending']);
        }
    }

    public function down(): void
    {
        Schema::table('form_submissions', fn (Blueprint $t) => $t->dropColumn(['order_kind', 'fulfil_status', 'purchase_sent_at']));
        Schema::table('chat_messages', fn (Blueprint $t) => $t->dropColumn(['seen_at', 'admin_name']));
    }
};
