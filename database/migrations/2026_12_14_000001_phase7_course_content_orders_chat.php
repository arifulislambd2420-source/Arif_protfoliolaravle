<?php

use App\Models\Form;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * - Courses: modules + lessons (video / document / text / link) and an optional access code
 * - "Buy now" order form (a normal form, so orders arrive in Leads and go to your automation webhook)
 * - Chatbot conversation log
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('courses', function (Blueprint $t) {
            if (! Schema::hasColumn('courses', 'curriculum')) {
                $t->longText('curriculum')->nullable();
            }
            if (! Schema::hasColumn('courses', 'access_code')) {
                $t->string('access_code', 80)->nullable();
            }
        });

        if (! Schema::hasTable('chat_messages')) {
            Schema::create('chat_messages', function (Blueprint $t) {
                $t->id();
                $t->string('session_id', 64)->index();
                $t->string('role', 12);               // user | bot
                $t->text('content');
                $t->string('page_url', 300)->nullable();
                $t->string('ip', 45)->nullable();
                $t->timestamp('created_at')->nullable()->index();
            });
        }

        if (! Form::where('slug', 'order')->exists()) {
            Form::create([
                'name' => 'Order / Buy now', 'slug' => 'order', 'button_text' => 'Place order', 'track_event' => 'InitiateCheckout',
                'success_message' => 'Thank you! Your order request is received. I will message you on WhatsApp with the payment details shortly.',
                'is_published' => true,
                'fields' => [
                    ['label' => 'Service / package', 'name' => 'package', 'type' => 'text', 'required' => true, 'options' => '', 'placeholder' => ''],
                    ['label' => 'Price', 'name' => 'price', 'type' => 'text', 'required' => false, 'options' => '', 'placeholder' => ''],
                    ['label' => 'Name', 'name' => 'name', 'type' => 'text', 'required' => true, 'options' => '', 'placeholder' => ''],
                    ['label' => 'Phone / WhatsApp', 'name' => 'phone', 'type' => 'tel', 'required' => true, 'options' => '', 'placeholder' => '01XXXXXXXXX'],
                    ['label' => 'Email', 'name' => 'email', 'type' => 'email', 'required' => false, 'options' => '', 'placeholder' => ''],
                    ['label' => 'Payment method', 'name' => 'payment_method', 'type' => 'select', 'required' => false, 'options' => 'bKash, Nagad, Bank transfer, Card / PayPal, Talk first', 'placeholder' => ''],
                    ['label' => 'Anything I should know?', 'name' => 'message', 'type' => 'textarea', 'required' => false, 'options' => '', 'placeholder' => ''],
                ],
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('chat_messages');
        Schema::table('courses', function (Blueprint $t) {
            $t->dropColumn(['curriculum', 'access_code']);
        });
        Form::where('slug', 'order')->delete();
    }
};
