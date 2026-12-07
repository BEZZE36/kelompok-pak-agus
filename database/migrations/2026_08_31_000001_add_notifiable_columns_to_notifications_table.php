<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adds nullable Laravel-standard notifiable morph columns to the custom
 * `notifications` table so the Admin model's Notifiable trait (morphMany
 * DatabaseNotification) can read/mark/delete admin notifications.
 *
 * Additive only: existing user-facing notification rows keep working with
 * null notifiable values; admin reads simply return zero rows until admin
 * notifications are actually created.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            $table->nullableMorphs('notifiable');
        });
    }

    public function down(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            $table->dropMorphs('notifiable');
        });
    }
};
