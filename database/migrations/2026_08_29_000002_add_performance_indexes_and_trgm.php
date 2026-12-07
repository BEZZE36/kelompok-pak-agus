<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Enable pg_trgm extension for fast ILIKE and substring searches
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('CREATE EXTENSION IF NOT EXISTS pg_trgm;');

            // Trigram GIN indexes
            DB::statement('CREATE INDEX IF NOT EXISTS idx_destinations_name_trgm ON destinations USING gin (name gin_trgm_ops);');
            DB::statement('CREATE INDEX IF NOT EXISTS idx_destinations_city_trgm ON destinations USING gin (city gin_trgm_ops);');
            DB::statement('CREATE INDEX IF NOT EXISTS idx_articles_title_trgm ON articles USING gin (title gin_trgm_ops);');
            DB::statement('CREATE INDEX IF NOT EXISTS idx_flora_name_trgm ON flora USING gin (name gin_trgm_ops);');
            DB::statement('CREATE INDEX IF NOT EXISTS idx_flora_sci_name_trgm ON flora USING gin (scientific_name gin_trgm_ops);');
            DB::statement('CREATE INDEX IF NOT EXISTS idx_fauna_name_trgm ON fauna USING gin (name gin_trgm_ops);');
            DB::statement('CREATE INDEX IF NOT EXISTS idx_fauna_sci_name_trgm ON fauna USING gin (scientific_name gin_trgm_ops);');
        }

        // 2. Composite performance indexes
        Schema::table('destination_images', function (Blueprint $table) {
            $table->index(['destination_id', 'is_primary', 'sort_order'], 'idx_dest_images_primary_sort');
        });

        Schema::table('destination_prices', function (Blueprint $table) {
            $table->index(['destination_id', 'is_active', 'price'], 'idx_dest_prices_active_price');
        });

        Schema::table('destination_comments', function (Blueprint $table) {
            $table->index(['destination_id', 'parent_id', 'is_visible', 'is_pinned'], 'idx_dest_comments_parent_vis');
        });

        if (Schema::hasTable('flora')) {
            Schema::table('flora', function (Blueprint $table) {
                $table->index(['is_active', 'is_featured', 'sort_order'], 'idx_flora_active_feat_sort');
            });
        }

        if (Schema::hasTable('fauna')) {
            Schema::table('fauna', function (Blueprint $table) {
                $table->index(['is_active', 'is_featured', 'sort_order'], 'idx_fauna_active_feat_sort');
            });
        }

        if (Schema::hasTable('galleries')) {
            Schema::table('galleries', function (Blueprint $table) {
                $table->index(['is_active', 'sort_order'], 'idx_galleries_active_sort');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('DROP INDEX IF EXISTS idx_destinations_name_trgm;');
            DB::statement('DROP INDEX IF EXISTS idx_destinations_city_trgm;');
            DB::statement('DROP INDEX IF EXISTS idx_articles_title_trgm;');
            DB::statement('DROP INDEX IF EXISTS idx_flora_name_trgm;');
            DB::statement('DROP INDEX IF EXISTS idx_flora_sci_name_trgm;');
            DB::statement('DROP INDEX IF EXISTS idx_fauna_name_trgm;');
            DB::statement('DROP INDEX IF EXISTS idx_fauna_sci_name_trgm;');
        }

        Schema::table('destination_images', function (Blueprint $table) {
            $table->dropIndex('idx_dest_images_primary_sort');
        });

        Schema::table('destination_prices', function (Blueprint $table) {
            $table->dropIndex('idx_dest_prices_active_price');
        });

        Schema::table('destination_comments', function (Blueprint $table) {
            $table->dropIndex('idx_dest_comments_parent_vis');
        });

        if (Schema::hasTable('flora')) {
            Schema::table('flora', function (Blueprint $table) {
                $table->dropIndex('idx_flora_active_feat_sort');
            });
        }

        if (Schema::hasTable('fauna')) {
            Schema::table('fauna', function (Blueprint $table) {
                $table->dropIndex('idx_fauna_active_feat_sort');
            });
        }

        if (Schema::hasTable('galleries')) {
            Schema::table('galleries', function (Blueprint $table) {
                $table->dropIndex('idx_galleries_active_sort');
            });
        }
    }
};
