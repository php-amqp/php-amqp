<?php

/**
 * Low-level access to a connection, e.g. to integrate with an event loop.
 *
 * Misuse can corrupt or drop the connection. Get an instance from AMQPConnection::io().
 * It always reflects the connection's current state, including after reconnecting.
 *
 * Driving a connection from your own select loop:
 *
 *     $io = $connection->io();
 *     while (true) {
 *         if ($io->hasBufferedInput()) {
 *             $ready = [$io->getStream()];
 *         } else {
 *             $ready = [$io->getStream(), $otherStream];
 *             stream_select($ready, $write, $except, 15); // below half the heartbeat interval
 *         }
 *         // consume with AMQP_NB_CONSUME so a partially received frame does not block
 *         $queue->consume($callback, AMQP_JUST_CONSUME | AMQP_NB_CONSUME);
 *         if ($ready === []) {
 *             $io->sendHeartbeat();
 *         }
 *     }
 */
final class AMQPConnectionIO
{
    private AMQPConnection $connection;

    private function __construct()
    {
    }

    /**
     * Get the connection's socket as a stream, for use with stream_select().
     * Pass it to socket_import_stream() to use it with socket_select().
     *
     * Reading, writing and changing the blocking mode fail with a warning, as they would corrupt the
     * connection. A Socket from socket_import_stream() bypasses this, so only select on it.
     * Closing the stream does not close the connection.
     *
     * librabbitmq may already have read data the socket no longer reports as readable, so check
     * hasBufferedInput() before waiting on the stream.
     *
     * @return resource|null The socket stream, or null when not connected
     */
    public function getStream()
    {
    }

    /**
     * Whether librabbitmq has buffered input that is not processed yet.
     * When true, consume before waiting on the stream.
     */
    public function hasBufferedInput(): bool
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
