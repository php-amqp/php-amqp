<?php

namespace AMQP;

use AMQP\Exceptions\ChannelException;
use AMQP\Exceptions\ConnectionException;
use AMQP\Exceptions\EnvelopeException;
use AMQP\Exceptions\QueueException;
use AMQP\Flags\AckFlags;
use AMQP\Flags\ConsumeFlags;
use AMQP\Flags\GetFlags;
use AMQP\Flags\NackFlags;
use AMQP\Flags\None;
use AMQP\Flags\QueueDeleteFlags;
use AMQP\Flags\QueueFlags;
use AMQP\Flags\RejectFlags;
use AMQP\Values\Decimal;
use AMQP\Values\Timestamp;
use AMQP\Values\Value;
use AMQPConnection;

/**
 * stub class representing AMQP\Queue from pecl-amqp
 */
class Queue
{
    private AMQPConnection|Connection $connection;

    private Channel $channel;

    private ?string $name = null;

    private ?string $consumerTag = null;

    private bool $passive = false;

    private bool $durable = false;

    private bool $exclusive = false;

    private bool $autoDelete = true;

    private array $arguments = [];

    /**
     * Create an instance of an Queue object.
     *
     * @param Channel $channel The amqp channel to use.
     *
     * @throws QueueException When amqp_channel is not connected to a
     *                        broker.
     * @throws ConnectionException If the connection to the broker was lost.
     */
    public function __construct(Channel $channel)
    {
    }

    /**
     * Acknowledge the receipt of a message.
     *
     * This method allows the acknowledgement of a message that is retrieved
     * without the Flags\AutoAck flag through Queue::get() or
     * Queue::consume()
     *
     * @param int $deliveryTag The message delivery tag of which to
     *                         acknowledge receipt.
     * @param AckFlags $flags Flags\Multiple to acknowledge all messages up to and including the delivery tag.
     * @throws ConnectionException If the connection to the broker was lost.
     * @throws ChannelException If the channel is not open.
     */
    public function ack(int $deliveryTag, AckFlags $flags = None::Flag): void
    {
    }

    /**
     * Bind the given queue to a routing key on an exchange.
     *
     * @param string $exchangeName Name of the exchange to bind to.
     * @param string $routingKey Pattern or routing key to bind with.
     * @param array $arguments Additional binding arguments.
     * @throws ConnectionException If the connection to the broker was lost.
     * @throws ChannelException If the channel is not open.
     */
    public function bind(string $exchangeName, ?string $routingKey = null, array $arguments = []): void
    {
    }

    /**
     * Cancel a queue that is already bound to an exchange and routing key.
     *
     * @param string $consumerTag The consumer tag to cancel. If no tag is provided,
     *                            or it is empty string, the latest consumer
     *                            tag on this queue will be taken and after
     *                            the successful cancellation request it will set to null.
     *                            If the consumer_tag parameter is empty and the latest
     *                            consumer tag is empty, no `basic.cancel` request will be
     *                            sent.
     *                            If either the consumer tag passed matches the latest tag
     *                            or no consumer tag was passed and the latest tag was used
     *                            the internal consumer tag will be set to null, so that
     *                            `Queue::getConsumerTag()` will return null afterwards.
     * @throws ConnectionException If the connection to the broker was lost.
     * @throws ChannelException If the channel is not open.
     */
    public function cancel(string $consumerTag = ''): void
    {
    }

    /**
     * Consume messages from a queue.
     *
     * Blocking function that will retrieve the next message from the queue as
     * it becomes available and will pass it off to the callback.
     *
     * @param callable|null $callback A callback function to which the
     *                                consumed message will be passed. The
     *                                function must accept at a minimum
     *                                one parameter, an Envelope object,
     *                                and an optional second parameter
     *                                the Queue object from which callback
     *                                was invoked. The Queue::consume() will
     *                                not return the processing thread back to
     *                                the PHP script until the callback
     *                                function returns FALSE.
     *                                If the callback is omitted or null is passed,
     *                                then the messages delivered to this client will
     *                                be made available to the first real callback
     *                                registered. That allows one to have a single
     *                                callback consuming from multiple queues.
     * @param ConsumeFlags $flags Flags\AutoAck acknowledges messages on delivery, Flags\NoLocal skips messages
     *                            published on this connection. Flags\JustConsume does not send basic.consume and
     *                            only dispatches messages of consumers declared before, all other flags except
     *                            Flags\NonBlocking are ignored then. Flags\NonBlocking returns as soon as no further
     *                            message is available instead of waiting for the read timeout.
     * @param string|null $consumerTag A string describing this consumer. Used
     *                                 for canceling subscriptions with cancel().
     *
     * @throws ChannelException If the channel is not open.
     * @throws ConnectionException If the connection to the broker was lost.
     * @throws EnvelopeException When no queue found for envelope.
     * @throws QueueException If timeout occurs (except with Flags\NonBlocking)
     *                        or queue is not exists.
     */
    public function consume(
        ?callable $callback = null,
        ConsumeFlags $flags = None::Flag,
        ?string $consumerTag = null
    ): void {
    }

    /**
     * Declare a new queue on the broker.
     *
     * @throws ChannelException If the channel is not open.
     * @throws ConnectionException If the connection to the broker was lost.
     * @throws QueueException On failure.
     *
     * @return int the message count.
     */
    public function declareQueue(): int
    {
    }

    /**
     * Declare a new queue on the broker.
     *
     * @throws ChannelException If the channel is not open.
     * @throws ConnectionException If the connection to the broker was lost.
     * @throws QueueException On failure.
     *
     * @return int the message count.
     */
    public function declare(): int
    {
    }

    /**
     * Delete a queue from the broker.
     *
     * This includes its entire contents of unread or unacknowledged messages.
     *
     * @param QueueDeleteFlags $flags Flags\IfUnused to only delete an unused queue, Flags\IfEmpty to only delete an
     *                                empty queue.
     *                                to indicate the queue should not be
     *                                deleted until no clients are connected to
     *                                it.
     *
     * @throws ChannelException If the channel is not open.
     * @throws ConnectionException If the connection to the broker was lost.
     *
     * @return int The number of deleted messages.
     */
    public function delete(QueueDeleteFlags $flags = None::Flag): int
    {
    }

    /**
     * Retrieve the next message from the queue.
     *
     * Retrieve the next available message from the queue. If no messages are
     * present in the queue, this function will return NULL immediately. This
     * is a non blocking alternative to the Queue::consume() method.
     * Currently, the only supported flag for the flags parameter is
     * Flags\AutoAck. If this flag is passed in, then the message returned will
     * automatically be marked as acknowledged by the broker as soon as the
     * frames are sent to the client.
     *
     * @param int $flags A bitmask of supported flags for the
     *                   method call. Currently, the only the
     *                   supported flag is Flags\AutoAck. If this
     *                   value is not provided, it will use the
     *                   value of ini-setting amqp.auto_ack.
     *
     * @throws ChannelException If the channel is not open.
     * @throws ConnectionException If the connection to the broker was lost.
     * @throws QueueException If queue is not exist.
     */
    public function get(GetFlags $flags = None::Flag): ?Envelope
    {
    }

    /**
     * Get all the flags currently set on the given queue.
     *
     * @return int An integer bitmask of all the flags currently set on this
     *             exchange object.
     */
    public function getFlags(): QueueFlags
    {
    }

    /**
     * Get the configured name.
     *
     * @return string|null The configured name as a string.
     */
    public function getName(): ?string
    {
    }

    /**
     * Mark a message as explicitly not acknowledged.
     *
     * Mark the message identified by delivery_tag as explicitly not
     * acknowledged. This method can only be called on messages that have not
     * yet been acknowledged, meaning that messages retrieved with by
     * Queue::consume() and Queue::get() and using the Flags\AutoAck
     * flag are not eligible. When called, the broker will immediately put the
     * message back onto the queue, instead of waiting until the connection is
     * closed. This method is only supported by the RabbitMQ broker. The
     * behavior of calling this method while connected to any other broker is
     * undefined.
     *
     * @param int $deliveryTag Delivery tag of last message to reject.
     * @param NackFlags $flags Flags\Requeue to requeue the message(s),
     *                         Flags\Multiple to nack all previous
     *                         unacked messages as well.
     * @throws ConnectionException If the connection to the broker was lost.
     * @throws ChannelException If the channel is not open.
     */
    public function nack(int $deliveryTag, NackFlags $flags = None::Flag): void
    {
    }

    /**
     * Mark one message as explicitly not acknowledged.
     *
     * Mark the message identified by delivery_tag as explicitly not
     * acknowledged. This method can only be called on messages that have not
     * yet been acknowledged, meaning that messages retrieved with by
     * Queue::consume() and Queue::get() and using the Flags\AutoAck
     * flag are not eligible.
     *
     * @param int $deliveryTag Delivery tag of the message to reject.
     * @param RejectFlags $flags Flags\Requeue to requeue the message(s).
     * @throws ConnectionException If the connection to the broker was lost.
     * @throws ChannelException If the channel is not open.
     */
    public function reject(int $deliveryTag, RejectFlags $flags = None::Flag): void
    {
    }

    /**
     * Recover unacknowledged messages delivered to the current consumer.
     *
     * Recover all the unacknowledged messages delivered to the current consumer.
     * If $requeue is true, the broker can redeliver the messages to different
     * consumers. If $requeue is FALSE, it can only redeliver it to the current
     * consumer. RabbitMQ does not implement $request = false.
     * This method exposes `basic.recover` from the AMQP spec.
     *
     * @param bool $requeue If TRUE, deliver to any consumer, if FALSE, deliver to the current consumer only
     * @throws ConnectionException If the connection to the broker was lost.
     * @throws ChannelException If the channel is not open.
     */
    public function recover(bool $requeue = true): void
    {
    }

    /**
     * Purge the contents of a queue.
     *
     * Returns the number of purged messages
     *
     * @throws ChannelException If the channel is not open.
     * @throws ConnectionException If the connection to the broker was lost.
     */
    public function purge(): int
    {
    }

    /**
     * Get the argument associated with the given key.
     *
     * @param string $argumentName The key to look up.
     * @throws QueueException If key does not exist
     * @return bool|int|float|string|null|array|Value|Decimal|Timestamp
     */
    public function getArgument(string $argumentName)
    {
    }

    /**
     * Set a queue argument.
     *
     * @param string $argumentName The argument name to set.
     * @param bool|int|float|string|null|array|Value|Decimal|Timestamp $argumentValue The argument value to set.
     */
    public function setArgument(string $argumentName, $argumentValue): void
    {
    }

    /**
     * Set a queue argument.
     *
     * @param string $argumentName The argument name to set.
     */
    public function removeArgument(string $argumentName): void
    {
    }

    /**
     * Set all arguments on the given queue.
     *
     * All other argument settings will be wiped.
     *
     * @param array $arguments An array of name/value pairs of arguments.
     */
    public function setArguments(array $arguments): void
    {
    }

    /**
     * Get all set arguments as an array of key/value pairs.
     *
     * @return array An array containing all the set key/value pairs.
     */
    public function getArguments(): array
    {
    }

    /**
     * Check whether a queue has specific argument.
     *
     * @param string $argumentName The argument name to check.
     */
    public function hasArgument(string $argumentName): bool
    {
    }

    /**
     * Set the flags on the queue.
     *
     * @param int|null $flags A bitmask of flags:
     *                        Flags\Durable, Flags\Passive,
     *                        Flags\Exclusive, Flags\AutoDelete.
     */
    public function setFlags(QueueFlags $flags = None::Flag): void
    {
    }

    /**
     * Set the queue name.
     *
     * @param string $name The name of the queue.
     */
    public function setName(string $name): void
    {
    }

    /**
     * Remove a routing key binding on an exchange from the given queue.
     *
     * @param string $exchangeName The name of the exchange on which the queue is bound.
     * @param string $routingKey The binding routing key used by the
     * @param array $arguments Additional binding arguments.
     * @throws ConnectionException If the connection to the broker was lost.
     * @throws ChannelException If the channel is not open.
     */
    public function unbind(string $exchangeName, ?string $routingKey = null, array $arguments = []): void
    {
    }

    /**
     * Get the Channel object in use
     */
    public function getChannel(): Channel
    {
    }

    /**
     * Get the connection object in use
     */
    public function getConnection(): AMQPConnection|Connection
    {
    }

    /**
     * Get latest consumer tag. If no consumer available or the latest on was canceled null will be returned.
     */
    public function getConsumerTag(): ?string
    {
    }
}
