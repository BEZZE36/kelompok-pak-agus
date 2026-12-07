<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('gallery_wishlists') || !Schema::hasTable('content_wishlists')) {
            return;
        }

        DB::table('gallery_wishlists')
            ->orderBy('id')
            ->chunkById(500, function ($rows): void {
                $payload = $rows->map(fn($row) => [
                    'user_id' => $row->user_id,
                    'content_type' => 'gallery',
                    'content_id' => $row->gallery_id,
                    'created_at' => $row->created_at,
                    'updated_at' => $row->updated_at,
                ])->all();

                DB::table('content_wishlists')->insertOrIgnore($payload);
            });

        Schema::drop('gallery_wishlists');
    }

    public function down(): void
    {
        if (Schema::hasTable('gallery_wishlists')) return;

        Schema::create('gallery_wishlists', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('gallery_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['gallery_id', 'user_id']);
        });

        if (!Schema::hasTable('content_wishlists')) return;
        $rows = DB::table('content_wishlists')->where('content_type', 'gallery')->get();
        DB::table('gallery_wishlists')->insertOrIgnore($rows->map(fn($row) => [
            'gallery_id' => $row->content_id,
            'user_id' => $row->user_id,
            'created_at' => $row->created_at,
            'updated_at' => $row->updated_at,
        ])->all());
    }
};
