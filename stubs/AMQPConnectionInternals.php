<?php

/**
 * Experimental: low-level access to a connection, e.g. to integrate with an event loop.
 *
 * Misuse can corrupt or drop the connection. Get an instance from AMQPConnection::expose().
 * It always reflects the connection's current state, including after reconnecting.
 *
 * Driving a connection from your own select loop:
 *
 *     $internals = $connection->expose();
 *     while (true) {
 *         if ($internals->isDataPending()) {
 *             $ready = [$internals->getSocket()];
 *         } else {
 *             $ready = [$internals->getSocket(), $otherStream];
 *             stream_select($ready, $write, $except, 15); // below half the heartbeat interval
 *         }
 *         // consume with AMQP_NB_CONSUME so a partially received frame does not block
 *         $queue->consume($callback, AMQP_JUST_CONSUME | AMQP_NB_CONSUME);
 *         if ($ready === []) {
 *             $internals->sendHeartbeat();
 *         }
 *     }
 */
final class AMQPConnectionInternals
{
    private AMQPConnection $connection;

    private function __construct()
    {
    }

    /**
     * Get the connection's socket as a stream, for use with stream_select().
     * Pass it to socket_import_stream() to use it with socket_select().
     *
     * Do not read from, write to or reconfigure the stream. Closing it does not close the connection.
     * librabbitmq may already have read data the socket no longer reports as readable, so check
     * isDataPending() before waiting on the socket.
     *
     * @return resource|null The socket stream, or null when not connected
     */
    public function getSocket()
    {
    }

    /**
     * Whether librabbitmq has already read data that is not processed yet.
     * When true, consume before waiting on the socket.
     */
    public function isDataPending(): bool
    {
    }

    /**
     * Send a heartbeat frame to the broker.
     *
     * librabbitmq only sends heartbeats while calling into the connection. Call this when waiting
     * outside of it for longer than half the heartbeat interval.
     *
     * @throws AMQPConnectionException When not connected or the heartbeat could not be sent
     */
    public function sendHeartbeat(): void
    {
    }
}
