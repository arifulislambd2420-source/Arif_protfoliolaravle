<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $t) {
            $t->id();
            $t->string('key')->unique();
            $t->longText('value')->nullable();
            $t->timestamps();
        });
        Schema::create('contents', function (Blueprint $t) {
            $t->id();
            $t->string('key')->unique();
            $t->longText('value')->nullable();
            $t->timestamps();
        });
        Schema::create('courses', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->string('slug')->unique();
            $t->text('excerpt')->nullable();
            $t->longText('body')->nullable();
            $t->string('image')->nullable();
            $t->string('price')->nullable();
            $t->string('sale_price')->nullable();
            $t->string('buy_url')->nullable();
            $t->string('youtube_url')->nullable();
            $t->boolean('is_published')->default(true);
            $t->integer('sort')->default(0);
            $t->timestamps();
        });
        Schema::create('videos', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->string('youtube_url');
            $t->string('category')->nullable();
            $t->text('description')->nullable();
            $t->boolean('is_published')->default(true);
            $t->integer('sort')->default(0);
            $t->timestamps();
        });
        Schema::create('posts', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->string('slug')->unique();
            $t->text('excerpt')->nullable();
            $t->longText('body')->nullable();
            $t->string('image')->nullable();
            $t->boolean('is_published')->default(true);
            $t->integer('sort')->default(0);
            $t->timestamps();
        });
        Schema::create('forms', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('slug')->unique();
            $t->json('fields')->nullable();
            $t->string('button_text')->nullable();
            $t->text('success_message')->nullable();
            $t->string('redirect_url')->nullable();
            $t->string('track_event')->nullable();
            $t->string('notify_email')->nullable();
            $t->boolean('is_published')->default(true);
            $t->integer('sort')->default(0);
            $t->timestamps();
        });
        Schema::create('form_submissions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('form_id')->constrained()->cascadeOnDelete();
            $t->json('data');
            $t->string('ip')->nullable();
            $t->text('user_agent')->nullable();
            $t->string('page_url')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['form_submissions', 'forms', 'posts', 'videos', 'courses', 'contents', 'settings'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
