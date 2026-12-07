<?php

/**
 * One-off: migrate data from legacy MySQL tnll_explore (XAMPP) into the
 * current PostgreSQL database, extracting base64 image_data blobs into
 * files on the B2 storage disk.
 *
 * Usage: php artisan tinker scripts/migrate-mysql-to-pg.php
 *
 * Safe to re-run: uses insert-or-update per row.
 */

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

$mysql = DB::connection('mysql_legacy');

// ---------------------------------------------------------------------------
// Helpers
// ---------------------------------------------------------------------------

$pg = DB::connection(config('database.default'));

/** Fetch all rows from a MySQL table as arrays. */
function mysqlRows(Illuminate\Database\ConnectionInterface $conn, string $table): array
{
    return $conn->table($table)->get()->map(fn ($r) => (array) $r)->all();
}

/** Column list of a PG table, lowercased. */
function pgCols(Illuminate\Database\ConnectionInterface $conn, string $table): array
{
    $rows = $conn->select(
        "select column_name from information_schema.columns where table_schema='public' and table_name=?",
        [$table]
    );
    $out = [];
    foreach ($rows as $r) {
        $arr = (array) $r;
        $out[] = strtolower(reset($arr));
    }
    return $out;
}

/** Insert a row into PG ignoring MySQL-only columns; update existing by id. */
function upsert(Illuminate\Database\ConnectionInterface $conn, string $table, array $row): void
{
    $cols = pgCols($conn, $table);
    $data = [];
    foreach ($row as $k => $v) {
        if (!in_array(strtolower($k), $cols, true)) {
            continue; // column missing in PG (e.g. image_data) — skip
        }
        $data[$k] = $v;
    }
    if (empty($data)) {
        return;
    }
    // Normalize zero/empty timestamps to NULL (PG rejects '0000-00-00 00:00:00')
    foreach ($data as $k => $v) {
        if (str_ends_with($k, '_at') && ($v === '0000-00-00 00:00:00' || $v === '')) {
            $data[$k] = null;
        }
    }
    if (!empty($data['id']) && $conn->table($table)->where('id', $data['id'])->exists()) {
        $conn->table($table)->where('id', $data['id'])->update($data);
        echo "UPD {$table}#{$data['id']}\n";
    } else {
        $conn->table($table)->insert($data);
        echo "INS {$table}#" . ($data['id'] ?? '?') . "\n";
    }
}

/**
 * Extract a base64 image blob into a file on B2. Returns the stored path
 * (e.g. "galleries/xxx.png") or null when there is no blob.
 */
function storeBlob(?string $b64, string $dir, string $mime, ?int $id = null): ?string
{
    if (!$b64) {
        return null;
    }
    $bin = base64_decode($b64, true);
    if ($bin === false || strlen($bin) < 100) {
        return null;
    }
    $extMap = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif', 'image/svg+xml' => 'svg'];
    $ext = $extMap[$mime] ?? 'bin';
    $path = $dir . '/' . ($id ? "legacy-{$id}." : '') . now()->format('YmdHis') . '.' . $ext;
    Storage::disk('b2')->put($path, $bin);
    echo "  B2+ {$path} (" . round(strlen($bin) / 1024) . " KB)\n";
    return $path;
}

// ---------------------------------------------------------------------------
// 1) Reference tables (no blobs)
// ---------------------------------------------------------------------------

$reference = [
    'roles' => 'id',
    'permissions' => 'id',
    'role_permission' => null,
    'admin_role' => null,
];

foreach (['roles', 'permissions'] as $t) {
    foreach (mysqlRows($mysql, $t) as $row) {
        upsert($pg, $t, $row);
    }
    echo "DONE {$t}: " . count(mysqlRows($mysql, $t)) . " rows read\n";
}

// role_permission pivot: composite PK — delete+insert
$pg->table('role_permission')->delete();
foreach ($mysql->table('role_permission')->get() as $r) {
    $pg->table('role_permission')->insert((array) $r);
}
echo 'DONE role_permission: ' . $mysql->table('role_permission')->count() . "\n";

// ---------------------------------------------------------------------------
// 2) Users & admins (must precede admin_role — FK)
// ---------------------------------------------------------------------------

foreach (mysqlRows($mysql, 'users') as $row) {
    upsert($pg, 'users', $row);
}
echo "DONE users: " . count(mysqlRows($mysql, 'users')) . "\n";

foreach (mysqlRows($mysql, 'admins') as $row) {
    // role enum('super_admin','admin') — PG varchar, same values
    upsert($pg, 'admins', $row);
}
echo "DONE admins: " . count(mysqlRows($mysql, 'admins')) . "\n";

// admin_role pivot (FK -> admins) — delete+insert after admins exist
$pg->table('admin_role')->delete();
foreach ($mysql->table('admin_role')->get() as $r) {
    $pg->table('admin_role')->insert((array) $r);
}
echo 'DONE admin_role: ' . $mysql->table('admin_role')->count() . "\n";

// ---------------------------------------------------------------------------
// 3) Destinations (with categories & prices)
// ---------------------------------------------------------------------------

foreach (mysqlRows($mysql, 'destination_categories') as $row) {
    upsert($pg, 'destination_categories', $row);
}
echo "DONE destination_categories\n";

foreach (mysqlRows($mysql, 'destinations') as $row) {
    upsert($pg, 'destinations', $row);
}
echo 'DONE destinations: ' . count(mysqlRows($mysql, 'destinations')) . "\n";

foreach (mysqlRows($mysql, 'destination_prices') as $row) {
    upsert($pg, 'destination_prices', $row);
}
echo 'DONE destination_prices: ' . count(mysqlRows($mysql, 'destination_prices')) . "\n";

// destination_images: 0 rows in MySQL — nothing to do

// ---------------------------------------------------------------------------
// 4) Galleries — extract PNG blobs to B2
// ---------------------------------------------------------------------------

$galCount = 0;
foreach ($mysql->table('galleries')->orderBy('id')->get() as $g) {
    $row = (array) $g;
    $stored = storeBlob($row['image_data'] ?? null, 'galleries', $row['image_mime'] ?? 'image/png', $row['id']);
    if ($stored) {
        $row['image_path'] = $stored;
    }
    unset($row['image_data']);
    // galleries has no image_data column in PG — upsert skips it anyway
    upsert($pg, 'galleries', $row);
    $galCount++;
}
echo "DONE galleries: {$galCount} (blobs extracted to B2)\n";

// gallery_categories
foreach (mysqlRows($mysql, 'gallery_categories') as $row) {
    upsert($pg, 'gallery_categories', $row);
}
echo "DONE gallery_categories\n";

// gallery_media: 0 rows — skip

// ---------------------------------------------------------------------------
// 5) Articles
// ---------------------------------------------------------------------------

$artCount = 0;
foreach ($mysql->table('articles')->orderBy('id')->get() as $a) {
    $row = (array) $a;
    unset($row['image_data']); // longblob, no longer used; featured_image path kept
    upsert($pg, 'articles', $row);
    $artCount++;
}
echo "DONE articles: {$artCount}\n";

foreach (['article_tags', 'article_tag', 'article_views', 'article_likes', 'article_favorites',
          'article_comments', 'article_comment_likes', 'article_revisions'] as $t) {
    $rows = mysqlRows($mysql, $t);
    foreach ($rows as $row) {
        upsert($pg, $t, $row);
    }
    echo "DONE {$t}: " . count($rows) . "\n";
}

// ---------------------------------------------------------------------------
// 6) Settings & other content
// ---------------------------------------------------------------------------

foreach (mysqlRows($mysql, 'settings') as $row) {
    upsert($pg, 'settings', $row);
}
echo "DONE settings: " . count(mysqlRows($mysql, 'settings')) . "\n";

foreach (['banners', 'announcements', 'flora', 'fauna', 'flora_images', 'fauna_images',
          'uploads', 'bad_words', 'blocked_commenters', 'visitor_logs', 'search_histories',
          'newsletter_subscribers', 'newsletter_campaigns', 'coupons', 'coupon_usages',
          'destination_comments', 'comment_likes', 'feedbacks', 'feedback_replies',
          'content_wishlists', 'wishlists', 'gallery_likes', 'gallery_wishlists',
          'gallery_comments', 'gallery_comment_likes', 'fauna_comments', 'fauna_comment_likes',
          'flora_comments', 'flora_comment_likes', 'activity_logs', 'otps', 'tickets',
          'push_subscriptions', 'payments', 'bookings', 'booking_items', 'events'] as $t) {
    // Some tables may not exist in either DB; guard both sides.
    try {
        $mysql->table($t)->count();
    } catch (Throwable) {
        echo "SKIP {$t} (mysql: no table)\n";
        continue;
    }
    try {
        pgCols($pg, $t);
    } catch (Throwable) {
        echo "SKIP {$t} (pg: no table)\n";
        continue;
    }
    $rows = mysqlRows($mysql, $t);
    foreach ($rows as $row) {
        // Strip blob columns that no longer exist in PG
        $row = array_filter($row, fn ($k) => !str_ends_with($k, '_data'), ARRAY_FILTER_USE_KEY);
        upsert($pg, $t, $row);
    }
    echo "DONE {$t}: " . count($rows) . "\n";
}

// Sync PG sequences past the highest migrated id, so future inserts don't collide.
$seqTables = ['users', 'admins', 'roles', 'permissions', 'destination_categories', 'destinations',
    'destination_prices', 'galleries', 'gallery_categories', 'articles', 'article_tags', 'article_revisions',
    'settings', 'banners', 'announcements', 'flora', 'fauna', 'uploads', 'events'];
foreach ($seqTables as $t) {
    try {
        $maxId = $pg->selectOne("select coalesce(max(id), 0) as m from \"{$t}\"")->m;
        $pg->statement("select setval(pg_get_serial_sequence('\"{$t}\"', 'id'), greatest({$maxId}, 1))");
        echo "SEQ {$t} -> {$maxId}\n";
    } catch (Throwable $e) {
        echo "SEQ SKIP {$t}: " . $e->getMessage() . "\n";
    }
}

echo "\n=== MIGRATION COMPLETE ===\n";
