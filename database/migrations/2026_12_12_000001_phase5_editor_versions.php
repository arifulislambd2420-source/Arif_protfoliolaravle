<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // what the visual editor looked like just before each save, so a bad edit can be undone later
        Schema::create('editor_versions', function (Blueprint $t) {
            $t->id();
            $t->string('page_key', 190)->index();
            $t->string('path', 200);
            $t->unsignedBigInteger('user_id')->nullable();
            $t->string('user_name')->nullable();
            $t->string('summary')->nullable();
            $t->json('data');
            $t->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('editor_versions');
    }
};
