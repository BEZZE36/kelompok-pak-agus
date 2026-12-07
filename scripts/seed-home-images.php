<?php

/**
 * One-off: attach real photos (copied to public/assets) to homepage content.
 * Run: php artisan tinker scripts/seed-home-images.php
 * Idempotent — safe to re-run (updates existing rows instead of duplicating).
 */

use App\Models\Article;
use App\Models\Destination;
use App\Models\Gallery;
use Illuminate\Support\Facades\DB;

$now = now();

// 1) DESTINATIONS — primary image per destination (destination_images table)
$destMap = [
    'danau-tambing-rano-kalimpaa'      => ['assets/destinations/danau-tambing.webp', 'Danau Tambing'],
    'camping-ground-danau-tambing'     => ['assets/destinations/danau-tambing-camp.webp', 'Camping Ground Danau Tambing'],
    'danau-lindu'                      => ['assets/destinations/danau-lindu.webp', 'Danau Lindu'],
    'situs-megalitikum-lembah-bada'    => ['assets/destinations/lembah-bada.webp', 'Situs Megalitikum Lembah Bada'],
    'air-panas-kamarora'               => ['assets/destinations/air-panas-kamarora.webp', 'Air Panas Kamarora'],
    'bird-watching-padeha'             => ['assets/destinations/maleo-birdwatching.webp', 'Bird Watching Padeha - Maleo'],
];

foreach ($destMap as $slug => [$path, $alt]) {
    $dest = Destination::where('slug', $slug)->first();
    if (!$dest) { echo "SKIP dest {$slug}\n"; continue; }

    // Ensure featured so homepage shows the ones with photos
    if (!$dest->is_featured) { $dest->is_featured = true; $dest->save(); }

    $existing = DB::table('destination_images')->where('destination_id', $dest->id)->first();
    if ($existing) {
        DB::table('destination_images')->where('id', $existing->id)->update([
            'image_path' => $path, 'alt_text' => $alt, 'is_primary' => true, 'updated_at' => $now,
        ]);
        echo "UPD dest_image {$slug}\n";
    } else {
        DB::table('destination_images')->insert([
            'destination_id' => $dest->id, 'image_path' => $path, 'alt_text' => $alt,
            'is_primary' => true, 'sort_order' => 0, 'created_at' => $now, 'updated_at' => $now,
        ]);
        echo "INS dest_image {$slug}\n";
    }
}

// 2) GALLERIES — image_path per gallery title
$galleryMap = [
    'Danau Tambing'        => 'assets/galleries/danau-tambing.webp',
    'Danau Lindu'          => 'assets/galleries/danau-lindu.webp',
    'Lembah Bada'          => 'assets/galleries/lembah-bada.webp',
    'Air Panas Kamarora'   => 'assets/galleries/air-panas-kamarora.webp',
    'Patung Megalitik'     => 'assets/galleries/patung-megalitik.webp',
    'Sunset Danau Lindu'   => 'assets/galleries/sunset-danau.webp',
    'Sawah Bertingkat'     => 'assets/galleries/sawah-lembah.webp',
    'Hutan Hujan Tropis'   => 'assets/galleries/kakatua.webp',
];

foreach ($galleryMap as $title => $path) {
    $n = Gallery::where('title', 'like', $title . '%')->update(['image_path' => $path]);
    echo ($n ? "UPD gallery {$title} ({$n})" : "SKIP gallery {$title}") . "\n";
}

// 3) ARTICLES & NEWS — featured_image by title keyword
$articleMap = [
    'Spesies Endemik Sulawesi'    => 'assets/articles/maleo-endemik.webp',
    'Anggrek TNLL'                => 'assets/articles/anggrek.webp',
    'Cagar Biosfer UNESCO'        => 'assets/articles/cagar-biosfer.webp',
    'Biodiversitas TNLL'          => 'assets/articles/biodiversitas.webp',
    'Ekosistem Hutan Hujan'       => 'assets/articles/hutan-hujan.webp',
    'Zingiberaceae'               => 'assets/articles/zingiberaceae.webp',
    'Penambangan Ilegal'          => 'assets/articles/kawasan-tnll.webp',
    'Curah Hujan Tinggi'          => 'assets/articles/hutan-hujan.webp',
    'Penertiban Penambangan'      => 'assets/articles/lembah-view.webp',
    'Konservasi Anoa'             => 'assets/articles/maleo-endemik.webp',
];

foreach ($articleMap as $kw => $path) {
    $n = Article::where('title', 'like', '%' . $kw . '%')->update(['featured_image' => $path]);
    echo ($n ? "UPD article '{$kw}' ({$n})" : "SKIP article '{$kw}'") . "\n";
}

// 4) Bust caches so homepage re-reads
Illuminate\Support\Facades\Cache::store('file')->flush();
echo "DONE\n";
