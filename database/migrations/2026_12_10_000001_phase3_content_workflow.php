<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['posts', 'courses', 'videos'] as $table) {
            Schema::table($table, function (Blueprint $t) use ($table) {
                $t->timestamp('publish_at')->nullable()->index();   // future date = scheduled
                if ($table !== 'videos') {
                    $t->string('meta_title')->nullable();
                    $t->string('meta_description', 320)->nullable();
                }
            });
        }

        // every save keeps the previous version so a mistake can be undone
        Schema::create('content_revisions', function (Blueprint $t) {
            $t->id();
            $t->string('type', 20);
            $t->unsignedBigInteger('item_id');
            $t->unsignedBigInteger('user_id')->nullable();
            $t->string('user_name')->nullable();
            $t->json('data');
            $t->timestamp('created_at')->useCurrent();
            $t->index(['type', 'item_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('content_revisions');
        foreach (['posts', 'courses', 'videos'] as $table) {
            Schema::table($table, function (Blueprint $t) use ($table) {
                $t->dropColumn($table === 'videos' ? ['publish_at'] : ['publish_at', 'meta_title', 'meta_description']);
            });
        }
    }
};
