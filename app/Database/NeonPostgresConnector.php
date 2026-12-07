<?php

namespace App\Database;

use Illuminate\Database\Connectors\PostgresConnector;

class NeonPostgresConnector extends PostgresConnector
{
    /**
     * Append the session-level `options` parameter (Neon endpoint ID) to the
     * DSN. libpq builds without SNI (e.g. XAMPP) cannot reach Neon without
     * it; modern clients accept it too, so it is safe to always send.
     *
     * @param  string  $dsn
     * @return string
     */
    protected function addSslOptions($dsn, array $config)
    {
        $dsn = parent::addSslOptions($dsn, $config);

        if (isset($config['connection_options'])) {
            $dsn .= ';options='.$config['connection_options'];
        }

        return $dsn;
    }
}
