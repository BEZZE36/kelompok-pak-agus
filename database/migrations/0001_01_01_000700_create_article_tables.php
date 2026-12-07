<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Article domain: articles, tags, comments, likes, favorites, views,
     * revisions and comment moderation tables.
     */
    public function up(): void
    {
        Schema::create('articles', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->text('excerpt')->nullable();
            $table->longText('content');
            $table->unsignedInteger('revision_count')->default(0);
            $table->timestamp('last_auto_save')->nullable();
            $table->string('featured_image')->nullable();
            $table->string('category')->default('wisata');
            $table->string('locale')->default('id');
            $table->foreignId('translation_of')->nullable()->constrained('articles')->nullOnDelete();
            $table->string('author_name')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('is_published')->default(false);
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_pinned')->default(false);
            $table->timestamp('published_at')->nullable();
            $table->timestamp('scheduled_at')->nullable();
            $table->timestamp('archived_at')->nullable();
            $table->unsignedInteger('views_count')->default(0);
            $table->unsignedBigInteger('likes_count')->default(0);
            $table->unsignedInteger('reading_time')->default(0);
            $table->string('meta_title')->nullable();
            $table->text('meta_description')->nullable();
            $table->string('meta_keywords')->nullable();
            $table->timestamps();

            $table->index(['is_published', 'category', 'published_at']);
            $table->index('views_count');
        });

        Schema::create('article_tags', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->unsignedInteger('articles_count')->default(0);
            $table->timestamps();
        });

        Schema::create('article_tag', function (Blueprint $table) {
            $table->foreignId('article_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tag_id')->constrained('article_tags')->cascadeOnDelete();
            $table->primary(['article_id', 'tag_id']);
        });

        Schema::create('article_comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('article_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('admin_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('article_comments')->cascadeOnDelete();
            $table->text('content');
            $table->boolean('is_visible')->default(true);
            $table->boolean('is_pinned')->default(false);
            $table->unsignedInteger('likes_count')->default(0);
            $table->string('status')->default('approved'); // pending, approved, rejected
            $table->boolean('is_reported')->default(false);
            $table->string('report_reason')->nullable();
            $table->timestamps();
        });

        Schema::create('article_comment_likes', function (Blueprint $table) {
            $table->foreignId('comment_id')->constrained('article_comments')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamp('created_at')->useCurrent();
            $table->primary(['comment_id', 'user_id']);
        });

        Schema::create('article_likes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('article_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['article_id', 'user_id']);
        });

        Schema::create('article_favorites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('article_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['article_id', 'user_id']);
        });

        Schema::create('article_views', function (Blueprint $table) {
            $table->id();
            $table->foreignId('article_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->string('referer', 500)->nullable();
            $table->string('device_type', 20)->nullable();
            $table->unsignedInteger('time_spent')->default(0);
            $table->timestamp('created_at')->useCurrent();

            $table->index(['article_id', 'created_at']);
            $table->index('created_at');
        });

        Schema::create('article_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('article_id')->constrained()->cascadeOnDelete();
            $table->foreignId('admin_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->text('excerpt')->nullable();
            $table->longText('content');
            $table->json('meta')->nullable();
            $table->string('change_summary')->nullable();
            $table->timestamps();

            $table->index(['article_id', 'created_at']);
        });

        Schema::create('blocked_commenters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('admin_id')->constrained()->cascadeOnDelete();
            $table->string('reason')->nullable();
            $table->timestamp('blocked_until')->nullable(); // null = permanent
            $table->timestamps();

            $table->unique('user_id');
        });

        Schema::create('bad_words', function (Blueprint $table) {
            $table->id();
            $table->string('word');
            $table->string('replacement')->default('***');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index('word');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bad_words');
        Schema::dropIfExists('blocked_commenters');
        Schema::dropIfExists('article_revisions');
        Schema::dropIfExists('article_views');
        Schema::dropIfExists('article_favorites');
        Schema::dropIfExists('article_likes');
        Schema::dropIfExists('article_comment_likes');
        Schema::dropIfExists('article_comments');
        Schema::dropIfExists('article_tag');
        Schema::dropIfExists('article_tags');
        Schema::dropIfExists('articles');
    }
};
