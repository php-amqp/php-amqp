<?php

namespace AMQP;

use AMQP\Exceptions\ConnectionException;

/**
 * Turns ConnectionInfo into open connections.
 *
 * Connecting again with equal connection info returns the open connection instead of opening another one. A
 * connection with adjusted timeouts is returned for its adjusted connection info.
 * Persistent connections stay open after the request and are reused by later requests of the same process.
 *
 *     $pool = new ConnectionPool();
 *     $connection = $pool->connect(ConnectionInfo::parse('amqp://guest:guest@localhost'));
 *     $channel = new Channel($connection);
 */
final class ConnectionPool
{
    public function __construct()
    {
    }

    /**
     * @throws ConnectionException If the connection could not be opened.
     */
    public function connect(ConnectionInfo $connectionInfo): Connection
    {
    }

    /**
     * Close the connection, including a persistent one, and remove it from the pool.
     *
     * @throws ConnectionException If the connection belongs to another pool.
     */
    public function disconnect(Connection $connection): void
    {
    }
}
