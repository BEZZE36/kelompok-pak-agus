<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Destination domains: categories, destinations, images and prices.
     */
    public function up(): void
    {
        Schema::create('destination_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('icon')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('destinations', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->foreignId('category_id')->nullable()->constrained('destination_categories')->nullOnDelete();
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->text('short_description')->nullable();
            $table->text('address');
            $table->string('city');
            $table->string('province')->default('Sulawesi Tengah');
            $table->decimal('latitude', 10, 8)->nullable();
            $table->decimal('longitude', 11, 8)->nullable();
            $table->text('google_maps_embed')->nullable();
            $table->text('operating_hours')->nullable();
            $table->string('contact_phone')->nullable();
            $table->string('contact_email')->nullable();
            $table->json('facilities')->nullable();
            $table->json('rules')->nullable();
            $table->json('parking_fees')->nullable();
            $table->string('meta_title')->nullable();
            $table->text('meta_description')->nullable();
            $table->string('keywords')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->boolean('show_operating_hours')->default(true);
            $table->boolean('show_facilities_rules')->default(true);
            $table->boolean('show_prices')->default(true);
            $table->boolean('show_parking_fees')->default(true);
            $table->boolean('is_active')->default(true);
            $table->decimal('rating', 2, 1)->default(0);
            $table->unsignedInteger('review_count')->default(0);
            $table->unsignedInteger('visitor_count')->default(0);
            $table->unsignedInteger('views_count')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['is_active', 'is_featured', 'rating']);
            $table->index(['category_id', 'is_active']);
            $table->index(['name', 'city']);
        });

        Schema::create('destination_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('destination_id')->constrained()->cascadeOnDelete();
            $table->string('image_path')->nullable();
            $table->string('alt_text')->nullable();
            $table->boolean('is_primary')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('destination_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('destination_id')->constrained()->cascadeOnDelete();
            $table->string('category', 100); // dewasa, anak, lansia, kendaraan_motor, etc.
            $table->string('label');
            $table->text('description')->nullable();
            $table->decimal('price', 12, 2);
            $table->decimal('weekend_price', 12, 2)->nullable();
            $table->unsignedInteger('min_age')->nullable();
            $table->unsignedInteger('max_age')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['destination_id', 'category']);
            $table->index(['destination_id', 'price']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('destination_prices');
        Schema::dropIfExists('destination_images');
        Schema::dropIfExists('destinations');
        Schema::dropIfExists('destination_categories');
    }
};
