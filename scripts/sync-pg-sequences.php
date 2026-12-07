<?php

/**
 * One-off: sync every PG table's id sequence past the current max(id),
 * so inserts after a bulk data migration don't collide on the PK.
 *
 * Usage: php artisan tinker scripts/sync-pg-sequences.php
 */

use Illuminate\Support\Facades\DB;

$tables = DB::select(
    "select c.relname as t
     from pg_class c
     join pg_namespace n on n.oid = c.relnamespace
     where n.nspname = 'public' and c.relkind = 'r'"
);

$fixed = 0;
foreach ($tables as $row) {
    $t = $row->t;
    $hasId = DB::selectOne(
        "select 1 as ok from information_schema.columns
         where table_schema='public' and table_name=? and column_name='id'",
        [$t]
    );
    if (!$hasId) {
        continue; // pivot tables without a single id column
    }
    $seq = DB::selectOne("select pg_get_serial_sequence('\"{$t}\"', 'id') as s");
    if (!$seq || !$seq->s) {
        continue; // no id sequence on this table
    }
    $max = (int) DB::selectOne("select coalesce(max(id), 0) as m from \"{$t}\"")->m;
    DB::statement("select setval('{$seq->s}', greatest({$max}, 1))");
    $fixed++;
    echo "SEQ {$t} -> {$max}\n";
}

echo "DONE: {$fixed} sequences synced\n";
