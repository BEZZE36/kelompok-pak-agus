<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Database Connection Name
    |--------------------------------------------------------------------------
    |
    | PostgreSQL (Neon) is the only supported database. The default connection
    | uses the pooled endpoint (PgBouncer) for application requests. Use the
    | "pgsql_direct" connection for migrations, backups, and restores, which
    | require a direct (non-pooled) session.
    |
    */

    'default' => env('DB_CONNECTION', 'pgsql'),

    /*
    |--------------------------------------------------------------------------
    | Database Connections
    |--------------------------------------------------------------------------
    */

    'connections' => [

        // Pooled connection (Neon PgBouncer) for normal application requests.
        'pgsql' => [
            'driver' => 'pgsql',
            'url' => env('DATABASE_URL'),
            'host' => env('DB_HOST', '127.0.0.1'),
            'port' => env('DB_PORT', '5432'),
            'database' => env('DB_DATABASE', 'tnll'),
            'username' => env('DB_USERNAME', 'postgres'),
            'password' => env('DB_PASSWORD', ''),
            'charset' => env('DB_CHARSET', 'utf8'),
            'prefix' => '',
            'prefix_indexes' => true,
            'search_path' => 'public',
            'sslmode' => env('PGSSLMODE', 'require'),
            'pgbouncer' => true,
        ],

        // Direct connection (no pooler) for migrations, pg_dump, and pg_restore.
        'pgsql_direct' => [
            'driver' => 'pgsql',
            'url' => env('DATABASE_URL_DIRECT'),
            'host' => env('DB_HOST', '127.0.0.1'),
            'port' => env('DB_PORT', '5432'),
            'database' => env('DB_DATABASE', 'tnll'),
            'username' => env('DB_USERNAME', 'postgres'),
            'password' => env('DB_PASSWORD', ''),
            'charset' => env('DB_CHARSET', 'utf8'),
            'prefix' => '',
            'prefix_indexes' => true,
            'search_path' => 'public',
            'sslmode' => env('PGSSLMODE', 'require'),
        ],

        // Legacy local XAMPP MySQL — used only by one-off migration scripts.
        'mysql_legacy' => [
            'driver' => 'mysql',
            'host' => env('MYSQL_LEGACY_HOST', '127.0.0.1'),
            'port' => env('MYSQL_LEGACY_PORT', '3306'),
            'database' => env('MYSQL_LEGACY_DATABASE', 'tnll_explore'),
            'username' => env('MYSQL_LEGACY_USERNAME', 'root'),
            'password' => env('MYSQL_LEGACY_PASSWORD', ''),
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix' => '',
            'strict' => false,
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Migration Repository Table
    |--------------------------------------------------------------------------
    */

    'migrations' => [
        'table' => 'migrations',
        'update_date_on_publish' => true,
    ],

];
