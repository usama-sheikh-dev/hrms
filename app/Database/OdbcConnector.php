<?php

namespace App\Database;

use Illuminate\Database\Connectors\Connector;
use Illuminate\Database\Connectors\ConnectorInterface;
use PDO;

class OdbcConnector extends Connector implements ConnectorInterface
{
    /**
     * Establish an ODBC connection via PDO.
     *
     * @param  array<string, mixed>  $config
     */
    public function connect(array $config): PDO
    {
        $options = $this->getOptions($config);
        $dsn = $this->getDsn($config);

        return $this->createConnection($dsn, $config, $options);
    }

    /**
     * @param  array<string, mixed>  $config
     */
    protected function getDsn(array $config): string
    {
        $dsn = (string) ($config['dsn'] ?? $config['database'] ?? '');

        if ($dsn === '') {
            throw new \InvalidArgumentException('ODBC connection requires a dsn (or database) value.');
        }

        if (! str_starts_with(strtolower($dsn), 'odbc:')) {
            $dsn = 'odbc:'.$dsn;
        }

        return $dsn;
    }
}
