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
     * Reading, writing, shutting down and changing the blocking mode fail with a warning, as they would
     * corrupt the connection. The descriptor is only handed out to stream_select() and socket_import_stream(),
     * so e.g. proc_open() refuses the stream. Closing the stream does not close the connection.
     *
     * This guards against accidents, not deliberate misuse: a Socket from socket_import_stream() is not
     * guarded, so only select on it.
     *
     * The stream belongs to the current connection. Once that connection is closed, by disconnecting,
     * reconnecting, losing the connection or destroying the AMQPConnection, the OS may reuse its descriptor
     * for another socket. The stream then refuses stream_select() and socket_import_stream() with a warning,
     * and reports EOF. Call getStream() again after reconnecting.
     *
     * A Socket from socket_import_stream() keeps the descriptor it was created with and cannot be guarded:
     * remove it from your event loop before disconnecting, discard it when the connection is lost, and
     * import a new one after reconnecting.
     *
     * librabbitmq may already have read data the socket no longer reports as readable, so check
     * hasBufferedInput() before waiting on the stream.
     *
     * @return resource|null The socket stream, or null when not connected or in a process forked after connecting
     */
    public function getStream()
    {
    }

    /**
     * Whether librabbitmq has buffered input that is not processed yet.
     * When true, consume before waiting on the stream.
     * Always false in a process forked after connecting.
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
