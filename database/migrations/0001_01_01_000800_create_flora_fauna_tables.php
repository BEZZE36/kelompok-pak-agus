<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Flora and fauna with their image galleries.
     */
    public function up(): void
    {
        Schema::create('flora', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique()->nullable();
            $table->string('local_name')->nullable();
            $table->string('scientific_name')->nullable();
            $table->text('description')->nullable();
            $table->string('best_time_to_visit')->nullable();
            $table->string('image_path')->nullable();
            $table->string('category')->default('umum'); // umum, langka, endemik
            $table->string('conservation_status')->nullable(); // LC, NT, VU, EN, CR
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedBigInteger('view_count')->default(0);
            $table->integer('sort_order')->default(0);
            $table->string('meta_title')->nullable();
            $table->text('meta_description')->nullable();
            $table->timestamps();

            $table->index(['is_active', 'is_featured', 'category']);
            $table->index('sort_order');
            $table->index('view_count');
        });

        Schema::create('fauna', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique()->nullable();
            $table->string('local_name')->nullable();
            $table->string('scientific_name')->nullable();
            $table->text('description')->nullable();
            $table->string('best_time_to_visit')->nullable();
            $table->string('image_path')->nullable();
            $table->string('habitat')->nullable();
            $table->string('conservation_status')->default('LC'); // LC, NT, VU, EN, CR
            $table->string('category')->default('umum'); // umum, langka, endemik
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedBigInteger('view_count')->default(0);
            $table->integer('sort_order')->default(0);
            $table->string('meta_title')->nullable();
            $table->text('meta_description')->nullable();
            $table->timestamps();

            $table->index(['is_active', 'is_featured', 'category']);
            $table->index('view_count');
        });

        Schema::create('flora_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('flora_id')->constrained('flora')->cascadeOnDelete();
            $table->string('image_path')->nullable();
            $table->integer('sort_order')->default(0);
            $table->boolean('is_primary')->default(false);
            $table->timestamps();
        });

        Schema::create('fauna_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fauna_id')->constrained('fauna')->cascadeOnDelete();
            $table->string('image_path')->nullable();
            $table->integer('sort_order')->default(0);
            $table->boolean('is_primary')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fauna_images');
        Schema::dropIfExists('flora_images');
        Schema::dropIfExists('fauna');
        Schema::dropIfExists('flora');
    }
};
