<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Content comments (destination, flora, fauna) and comment like tables.
     */
    public function up(): void
    {
        Schema::create('destination_comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('destination_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('admin_id')->nullable()->constrained('admins')->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('destination_comments')->cascadeOnDelete();
            $table->text('content');
            $table->string('image')->nullable();
            $table->unsignedTinyInteger('rating')->nullable();
            $table->boolean('is_visible')->default(true);
            $table->boolean('is_pinned')->default(false);
            $table->unsignedInteger('likes_count')->default(0);
            $table->unsignedInteger('dislikes_count')->default(0);
            $table->timestamps();

            $table->index(['destination_id', 'is_visible']);
            $table->index(['destination_id', 'is_pinned']);
        });

        Schema::create('flora_comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('admin_id')->nullable()->constrained('admins')->cascadeOnDelete();
            $table->foreignId('flora_id')->constrained('flora')->cascadeOnDelete();
            $table->text('content');
            $table->boolean('is_approved')->default(true);
            $table->boolean('is_pinned')->default(false);
            $table->foreignId('parent_id')->nullable()->constrained('flora_comments')->cascadeOnDelete();
            $table->timestamps();

            $table->index(['flora_id', 'is_approved']);
        });

        Schema::create('fauna_comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('admin_id')->nullable()->constrained('admins')->cascadeOnDelete();
            $table->foreignId('fauna_id')->constrained('fauna')->cascadeOnDelete();
            $table->text('content');
            $table->boolean('is_approved')->default(true);
            $table->boolean('is_pinned')->default(false);
            $table->foreignId('parent_id')->nullable()->constrained('fauna_comments')->cascadeOnDelete();
            $table->timestamps();

            $table->index(['fauna_id', 'is_approved']);
        });

        // Generic polymorphic likes for destination comments (CommentLike model)
        Schema::create('comment_likes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('comment_id');
            $table->string('comment_type'); // destination, flora, fauna, etc.
            $table->string('type', 10)->default('like'); // like, dislike
            $table->timestamps();

            $table->unique(['user_id', 'comment_id', 'comment_type']);
            $table->index(['comment_id', 'comment_type']);
        });

        Schema::create('flora_comment_likes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('flora_comment_id')->constrained('flora_comments')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->boolean('is_like')->default(true); // true = like, false = dislike
            $table->timestamps();

            $table->unique(['flora_comment_id', 'user_id']);
        });

        Schema::create('fauna_comment_likes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fauna_comment_id')->constrained('fauna_comments')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->boolean('is_like')->default(true);
            $table->timestamps();

            $table->unique(['fauna_comment_id', 'user_id']);
        });

        Schema::create('gallery_comment_likes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('gallery_comment_id')->constrained('gallery_comments')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->boolean('is_like')->default(true);
            $table->timestamps();

            $table->unique(['gallery_comment_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gallery_comment_likes');
        Schema::dropIfExists('fauna_comment_likes');
        Schema::dropIfExists('flora_comment_likes');
        Schema::dropIfExists('comment_likes');
        Schema::dropIfExists('fauna_comments');
        Schema::dropIfExists('flora_comments');
        Schema::dropIfExists('destination_comments');
    }
};
