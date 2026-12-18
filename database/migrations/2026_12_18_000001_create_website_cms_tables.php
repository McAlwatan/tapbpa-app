<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('bout_headline')->nullable();
            $table->string('weight_class')->nullable();
            $table->dateTime('event_date');
            $table->string('venue');
            $table->string('city')->default('Dar es Salaam');
            $table->string('promoter_name')->nullable();
            $table->string('status')->default('upcoming'); // upcoming, completed, cancelled
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_published')->default(true);
            $table->string('poster_path')->nullable();
            $table->text('summary')->nullable();
            $table->text('result_summary')->nullable();
            $table->string('ticket_info')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['is_published', 'status', 'event_date']);
        });

        Schema::create('news_posts', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('category')->default('announcement'); // announcement, fight_news, bmt_update, press_release
            $table->text('excerpt')->nullable();
            $table->longText('body');
            $table->string('cover_image')->nullable();
            $table->boolean('is_published')->default(true);
            $table->timestamp('published_at')->nullable();
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['is_published', 'published_at']);
        });

        Schema::create('gallery_items', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('category')->default('fights'); // fights, weigh_ins, events, leadership
            $table->text('caption')->nullable();
            $table->string('image_path');
            $table->date('event_date')->nullable();
            $table->integer('sort_order')->default(0);
            $table->boolean('is_published')->default(true);
            $table->timestamps();

            $table->index(['is_published', 'category', 'sort_order']);
        });

        Schema::create('contact_messages', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->string('subject');
            $table->text('message');
            $table->boolean('is_read')->default(false);
            $table->timestamps();

            $table->index(['is_read', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contact_messages');
        Schema::dropIfExists('gallery_items');
        Schema::dropIfExists('news_posts');
        Schema::dropIfExists('events');
    }
};
