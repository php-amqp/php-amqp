<?php

namespace AMQP;

use AMQP\Exceptions\ConnectionException;
use ValueError;

/**
 * An open connection to the broker, created by ConnectionPool::connect().
 */
final class Connection
{
    private ConnectionInfo $connectionInfo;

    private function __construct()
    {
    }

    /**
     * The info the connection was opened with, including adjusted timeouts.
     */
    public function getConnectionInfo(): ConnectionInfo
    {
    }

    /**
     * Whether the connection is open. A connection lost or inherited from a parent process is not.
     */
    public function isConnected(): bool
    {
    }

    /**
     * The pool returns the connection for its adjusted connection info from now on, and opens another connection for
     * the previous one.
     *
     * @param float $timeout In seconds, 0 for no timeout.
     *
     * @throws ValueError If the timeout is negative.
     * @throws ConnectionException If the connection is closed or its pool already holds another open connection for
     *                             the adjusted connection info.
     */
    public function adjustReadTimeout(float $timeout): void
    {
    }

    /**
     * The pool returns the connection for its adjusted connection info from now on, and opens another connection for
     * the previous one.
     *
     * @param float $timeout In seconds, 0 for no timeout.
     *
     * @throws ValueError If the timeout is negative.
     * @throws ConnectionException If the connection is closed or its pool already holds another open connection for
     *                             the adjusted connection info.
     */
    public function adjustWriteTimeout(float $timeout): void
    {
    }

    /**
     * The pool returns the connection for its adjusted connection info from now on, and opens another connection for
     * the previous one.
     *
     * @param float $timeout In seconds, 0 for no timeout.
     *
     * @throws ValueError If the timeout is negative.
     * @throws ConnectionException If the connection is closed or its pool already holds another open connection for
     *                             the adjusted connection info.
     */
    public function adjustRpcTimeout(float $timeout): void
    {
    }

    /**
     * Number of open channels, 0 when not connected.
     */
    public function getUsedChannels(): int
    {
    }

    /**
     * Maximum number of channels negotiated with the broker, the requested one when not connected.
     */
    public function getMaxChannels(): int
    {
    }

    /**
     * Maximum frame size in bytes negotiated with the broker, the requested one when not connected.
     */
    public function getMaxFrameSize(): int
    {
    }

    /**
     * Heartbeat interval in seconds negotiated with the broker, the requested one when not connected.
     */
    public function getHeartbeatInterval(): int
    {
    }

    /**
     * Low-level access to the connection, e.g. to integrate with an event loop.
     */
    public function io(): ConnectionIO
    {
    }
}
