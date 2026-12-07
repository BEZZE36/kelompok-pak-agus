<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Announcements, banners and events.
     */
    public function up(): void
    {
        Schema::create('announcements', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('message');
            $table->string('type')->default('banner'); // banner, fullscreen
            $table->string('notification_type')->default('info'); // info, success, warning, danger
            $table->string('bg_color')->default('#059669');
            $table->string('text_color')->default('#ffffff');
            $table->string('link_url')->nullable();
            $table->string('link_text')->nullable();
            $table->boolean('is_dismissible')->default(true);
            $table->boolean('is_active')->default(false);
            $table->integer('priority')->default(0);
            $table->timestamp('start_at')->nullable();
            $table->timestamp('end_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('admins')->nullOnDelete();

            // Analytics
            $table->unsignedInteger('view_count')->default(0);
            $table->unsignedInteger('click_count')->default(0);
            $table->unsignedInteger('dismiss_count')->default(0);

            // Targeting
            $table->string('target_audience')->default('all'); // all, guest, authenticated, first_visit
            $table->json('target_pages')->nullable();
            $table->json('exclude_pages')->nullable();
            $table->string('position')->default('top'); // top, bottom, floating
            $table->json('show_days')->nullable();
            $table->time('show_time_start')->nullable();
            $table->time('show_time_end')->nullable();
            $table->string('animation_type', 50)->default('fade');

            // Image & countdown
            $table->string('image_path')->nullable();
            $table->boolean('show_countdown')->default(false);
            $table->string('countdown_label', 100)->nullable();
            $table->json('extra_buttons')->nullable();
            $table->text('history_log')->nullable();

            $table->timestamps();

            $table->index(['is_active', 'start_at', 'end_at']);
        });

        Schema::create('banners', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('subtitle')->nullable();
            $table->string('image_path');
            $table->string('mobile_image_path')->nullable();
            $table->string('link_url')->nullable();
            $table->string('link_target')->default('_self'); // _self, _blank
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamp('start_at')->nullable();
            $table->timestamp('end_at')->nullable();
            $table->timestamps();

            $table->index(['is_active', 'sort_order']);
        });

        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->text('content')->nullable();
            $table->string('image')->nullable();
            $table->string('location')->nullable();
            $table->dateTime('start_date');
            $table->dateTime('end_date')->nullable();
            $table->integer('capacity')->nullable();
            $table->decimal('price', 12, 0)->default(0);
            $table->string('status')->default('draft'); // draft, published, cancelled, completed
            $table->string('category')->default('other'); // festival, workshop, hiking, conservation, education, other
            $table->foreignId('created_by')->constrained('admins')->cascadeOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('events');
        Schema::dropIfExists('banners');
        Schema::dropIfExists('announcements');
    }
};
