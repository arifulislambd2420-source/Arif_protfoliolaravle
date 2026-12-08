<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Services, projects, case studies, reviews and products share one table (the "type" column says which).
        Schema::create('catalog_items', function (Blueprint $t) {
            $t->id();
            $t->string('type', 20)->index();
            $t->string('title');
            $t->string('slug')->nullable();
            $t->text('excerpt')->nullable();
            $t->longText('body')->nullable();
            $t->string('image', 500)->nullable();
            $t->string('category', 120)->nullable()->index();
            $t->string('tags', 300)->nullable();
            $t->string('price', 60)->nullable();
            $t->string('sale_price', 60)->nullable();
            $t->string('link_url', 500)->nullable();
            $t->string('link_label', 80)->nullable();
            $t->string('client', 160)->nullable();
            $t->string('role', 160)->nullable();
            $t->unsignedTinyInteger('rating')->default(5);
            $t->string('meta_title')->nullable();
            $t->string('meta_description', 320)->nullable();
            $t->boolean('noindex')->default(false);
            $t->string('canonical_url')->nullable();
            $t->boolean('is_published')->default(false);
            $t->timestamp('publish_at')->nullable();
            $t->boolean('show_home')->default(false);
            $t->integer('sort')->default(0);
            $t->timestamps();
            $t->unique(['type', 'slug']);
        });

        // blog posts, courses and videos get the same "organise + home page" fields
        foreach (['posts', 'courses', 'videos'] as $table) {
            Schema::table($table, function (Blueprint $t) use ($table) {
                if (! Schema::hasColumn($table, 'category')) {
                    $t->string('category', 120)->nullable();
                }
                if (! Schema::hasColumn($table, 'tags')) {
                    $t->string('tags', 300)->nullable();
                }
                if (! Schema::hasColumn($table, 'show_home')) {
                    $t->boolean('show_home')->default(false);
                }
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('catalog_items');
        foreach (['posts', 'courses', 'videos'] as $table) {
            Schema::table($table, function (Blueprint $t) use ($table) {
                foreach (['tags', 'show_home'] as $c) {
                    if (Schema::hasColumn($table, $c)) {
                        $t->dropColumn($c);
                    }
                }
            });
        }
    }
};
