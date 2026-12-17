<?php

namespace AMQP;

use AMQP\Exceptions\ChannelException;
use AMQP\Exceptions\ConnectionException;
use AMQP\Exceptions\QueueException;
use AMQPConnection;

/**
 * stub class representing AMQP\Channel from pecl-amqp
 */
class Channel
{
    private AMQPConnection|Connection $connection;

    private ?int $prefetchCount = null;

    private ?int $prefetchSize;

    private ?int $globalPrefetchCount;

    private ?int $globalPrefetchSize;

    private array $consumers = [];

    /**
     * Create an instance of a Channel object.
     *
     * @param AMQPConnection|Connection $connection A connection
     *                                              with an active connection to a
     *                                              broker.
     *
     * @throws ConnectionException If the connection to the broker
     *                             was lost.
     */
    public function __construct(AMQPConnection|Connection $connection)
    {
    }

    /**
     * Commit a pending transaction.
     *
     * @throws ChannelException If no transaction was started prior to
     *                          calling this method.
     * @throws ConnectionException If the connection to the broker was lost.
     */
    public function commitTransaction(): void
    {
    }

    /**
     * Check the channel connection.
     *
     * @return bool Indicates whether the channel is connected.
     */
    public function isConnected(): bool
    {
    }

    /**
     * Closes the channel.
     */
    public function close(): void
    {
    }

    /**
     * Return internal channel ID
     */
    public function getChannelId(): int
    {
    }

    /**
     * Set the Quality Of Service settings for the given channel.
     *
     * Specify the amount of data to prefetch in terms of window size (octets)
     * or number of messages from a queue during a Queue::consume() or
     * Queue::get() method call. The client will prefetch data up to size
     * octets or count messages from the server, whichever limit is hit first.
     * Setting either value to 0 will instruct the client to ignore that
     * particular setting. A call to Channel::qos() will overwrite any
     * values set by calling Channel::setPrefetchSize() and
     * Channel::setPrefetchCount(). If the call to either
     * Queue::consume() or Queue::get() is done with the Flags\AutoAck
     * flag set, the client will not do any prefetching of data, regardless of
     * the QOS settings.
     *
     * @param int $size The window size, in octets, to prefetch.
     * @param int $count The number of messages to prefetch.
     * @param bool $global TRUE for global, FALSE for consumer. FALSE by default.
     *
     * @throws ConnectionException If the connection to the broker was lost.
     */
    public function qos(int $size, int $count, bool $global = false): void
    {
    }

    /**
     * Rollback an existing transaction. Channel::startTransaction() must
     * be called prior to this.
     *
     * @throws ChannelException If no transaction was started prior to
     *                          calling this method.
     * @throws ConnectionException If the connection to the broker was lost.
     */
    public function rollbackTransaction(): void
    {
    }

    /**
     * Set the number of messages to prefetch from the broker for each consumer.
     *
     * Set the number of messages to prefetch from the broker during a call to
     * Queue::consume() or Queue::get().
     *
     * @param int $count The number of messages to prefetch.
     *
     * @throws ConnectionException If the connection to the broker was lost.
     */
    public function setPrefetchCount(int $count): void
    {
    }

    /**
     * Get the number of messages to prefetch from the broker for each consumer.
     */
    public function getPrefetchCount(): int
    {
    }

    /**
     * Set the window size to prefetch from the broker for each consumer.
     *
     * Set the prefetch window size, in octets, during a call to
     * Queue::consume() or Queue::get(). Any call to this method will
     * automatically set the prefetch message count to 0, meaning that the
     * prefetch message count setting will be ignored. If the call to either
     * Queue::consume() or Queue::get() is done with the Flags\AutoAck
     * flag set, this setting will be ignored.
     *
     * @param int $size The window size, in octets, to prefetch.
     *
     * @throws ConnectionException If the connection to the broker was lost.
     */
    public function setPrefetchSize(int $size): void
    {
    }

    /**
     * Get the window size to prefetch from the broker for each consumer.
     */
    public function getPrefetchSize(): int
    {
    }

    /**
     * Set the number of messages to prefetch from the broker across all consumers.
     *
     * Set the number of messages to prefetch from the broker during a call to
     * Queue::consume() or Queue::get().
     *
     * @param int $count The number of messages to prefetch.
     *
     * @throws ConnectionException If the connection to the broker was lost.
     */
    public function setGlobalPrefetchCount(int $count): void
    {
    }

    /**
     * Get the number of messages to prefetch from the broker across all consumers.
     */
    public function getGlobalPrefetchCount(): int
    {
    }

    /**
     * Set the window size to prefetch from the broker for all consumers.
     *
     * Set the prefetch window size, in octets, during a call to
     * Queue::consume() or Queue::get(). Any call to this method will
     * automatically set the prefetch message count to 0, meaning that the
     * prefetch message count setting will be ignored. If the call to either
     * Queue::consume() or Queue::get() is done with the Flags\AutoAck
     * flag set, this setting will be ignored.
     *
     * @param int $size The window size, in octets, to prefetch.
     *
     * @throws ConnectionException If the connection to the broker was lost.
     */
    public function setGlobalPrefetchSize(int $size): void
    {
    }

    /**
     * Get the window size to prefetch from the broker for all consumers.
     */
    public function getGlobalPrefetchSize(): int
    {
    }

    /**
     * This method must be called on the given channel prior to calling
     * Channel::commitTransaction() or Channel::rollbackTransaction().
     *
     * @throws ConnectionException If the connection to the broker was lost.
     */
    public function startTransaction(): void
    {
    }

    /**
     * Get the connection object in use
     */
    public function getConnection(): AMQPConnection|Connection
    {
    }

    /**
     * Redeliver unacknowledged messages.
     */
    public function basicRecover(bool $requeue = true): void
    {
    }

    /**
     * Set the channel to use publisher acknowledgements. This can only used on a non-transactional channel.
     */
    public function confirmSelect(): void
    {
    }

    /**
     * Set callback to process basic.ack and basic.nac AMQP server methods (applicable when channel in confirm mode).
     *
     * Callback functions with all arguments have the following signature:
     *
     *      function ack_callback(int $delivery_tag, bool $multiple) : bool;
     *      function nack_callback(int $delivery_tag, bool $multiple, bool $requeue) : bool;
     *
     * and should return boolean FALSE when wait loop should be canceled.
     *
     * Note, basic.nack server method will only be delivered if an internal error occurs in the Erlang process
     * responsible for a queue (see https://www.rabbitmq.com/confirms.html for details).
     */
    public function setConfirmCallback(?callable $ackCallback, ?callable $nackCallback = null): void
    {
    }

    /**
     * Dispatch publisher confirms and basic.return messages until a callback returns false.
     *
     * Track outstanding publishes in the callbacks. Returning true after the last confirm keeps
     * the loop running. A zero timeout waits indefinitely, a positive timeout limits each wait.
     *
     * @param float $timeout Timeout in seconds. May be fractional.
     *
     * @throws QueueException If timeout occurs.
     */
    public function waitForConfirm(float $timeout = 0.0): void
    {
    }

    /**
     * Set callback to process basic.return AMQP server method
     *
     * Callback function with all arguments has the following signature:
     *
     *      function callback(int $reply_code,
     *                        string $reply_text,
     *                        string $exchange,
     *                        string $routing_key,
     *                        BasicProperties $properties,
     *                        string $body) : bool;
     *
     * and should return boolean FALSE when wait loop should be canceled.
     */
    public function setReturnCallback(?callable $returnCallback): void
    {
    }

    /**
     * Start wait loop for basic.return AMQP server methods
     *
     * @param float $timeout Timeout in seconds. May be fractional.
     *
     * @throws QueueException If timeout occurs.
     */
    public function waitForBasicReturn(float $timeout = 0.0): void
    {
    }

    /**
     * Return array of current consumers where key is consumer and value is Queue consumer is running on
     *
     * @return Queue[]
     */
    public function getConsumers(): array
    {
    }
}
