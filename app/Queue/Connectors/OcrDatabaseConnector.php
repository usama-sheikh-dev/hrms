<?php

namespace App\Queue\Connectors;

use App\Queue\OcrDatabaseQueue;
use Illuminate\Queue\Connectors\DatabaseConnector;
use Illuminate\Database\ConnectionResolverInterface;

class OcrDatabaseConnector extends DatabaseConnector
{
    /**
     * Establish a queue connection.
     *
     * @param  array  $config
     * @return \Illuminate\Contracts\Queue\Queue
     */
    public function connect(array $config)
    {
        return new OcrDatabaseQueue(
            $this->connections->connection($config['connection'] ?? null),
            $config['table'],
            $config['queue'] ?? 'default',
            $config['retry_after'] ?? 90,
            $config['after_commit'] ?? false
        );
    }
}
