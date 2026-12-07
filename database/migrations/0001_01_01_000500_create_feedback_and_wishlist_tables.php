<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Feedbacks, feedback replies and wishlists (destinations + generic content).
     */
    public function up(): void
    {
        Schema::create('feedbacks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('destination_id')->nullable()->constrained()->nullOnDelete();
            $table->string('display_name')->nullable();
            $table->boolean('is_anonymous')->default(false);
            $table->string('subject');
            $table->text('message');
            $table->string('contact_whatsapp')->nullable();
            $table->string('contact_email')->nullable();
            $table->unsignedTinyInteger('rating')->nullable(); // 1-5 stars
            $table->json('images')->nullable();
            $table->string('status')->default('unread'); // unread, read, replied, archived
            $table->boolean('is_published')->default(true);
            $table->string('ip_address')->nullable();
            $table->timestamps();

            $table->index(['is_published', 'status', 'created_at']);
        });

        Schema::create('feedback_replies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('feedback_id')->constrained('feedbacks')->cascadeOnDelete();
            $table->foreignId('admin_id')->constrained()->cascadeOnDelete();
            $table->text('reply_message');
            $table->boolean('is_public')->default(true);
            $table->timestamps();
        });

        Schema::create('wishlists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('destination_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['user_id', 'destination_id']);
        });

        Schema::create('content_wishlists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('content_type'); // flora, fauna, article, news, gallery
            $table->unsignedBigInteger('content_id');
            $table->timestamps();

            $table->unique(['user_id', 'content_type', 'content_id']);
            $table->index(['content_type', 'content_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('content_wishlists');
        Schema::dropIfExists('wishlists');
        Schema::dropIfExists('feedback_replies');
        Schema::dropIfExists('feedbacks');
    }
};
