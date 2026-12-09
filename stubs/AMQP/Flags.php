<?php

namespace AMQP;

/**
 * Flags for the $flags parameters of Channel, Exchange and Queue methods, combine them with "|"
 */
final class Flags
{
    /**
     * Passing in this constant as a flag will forcefully disable all other flags.
     * Use this if you want to temporarily disable the amqp.auto_ack ini setting.
     *
     * @var int
     */
    public const NOPARAM = 0;

    /**
     * Passing in this constant as a flag to proper methods will forcefully ignore all other flags.
     * Do not send basic.consume request during Queue::consume(). Use this if you want to run callback on top of previously
     * declared consumers.
     *
     * @var int
     */
    public const JUST_CONSUME = 1;

    /**
     * Durable exchanges and queues will survive a broker restart, complete with all of their data.
     *
     * @var int
     */
    public const DURABLE = 2;

    /**
     * Passive exchanges and queues will not be redeclared, but the broker will throw an error if the exchange or queue does not exist.
     *
     * @var int
     */
    public const PASSIVE = 4;

    /**
     * Valid for queues only, this flag indicates that only one client can be listening to and consuming from this queue.
     *
     * @var int
     */
    public const EXCLUSIVE = 8;

    /**
     * For exchanges, the auto delete flag indicates that the exchange will be deleted as soon as no more queues are bound
     * to it. If no queues were ever bound the exchange, the exchange will never be deleted. For queues, the auto delete
     * flag indicates that the queue will be deleted as soon as there are no more listeners subscribed to it. If no
     * subscription has ever been active, the queue will never be deleted. Note: Exclusive queues will always be
     * automatically deleted with the client disconnects.
     *
     * @var int
     */
    public const AUTODELETE = 16;

    /**
     * Clients are not allowed to make specific queue bindings to exchanges defined with this flag.
     *
     * @var int
     */
    public const INTERNAL = 32;

    /**
     * When passed to the consume method for a clustered environment, do not consume from the local node.
     *
     * @var int
     */
    public const NOLOCAL = 64;

    /**
     * When passed to the {@link Queue::get()} and {@link Queue::consume()} methods as a flag,
     * the messages will be immediately marked as acknowledged by the server upon delivery.
     *
     * @var int
     */
    public const AUTOACK = 128;

    /**
     * Passed on queue creation, this flag indicates that the queue should be deleted if it becomes empty.
     *
     * @var int
     */
    public const IFEMPTY = 256;

    /**
     * Passed on queue or exchange creation, this flag indicates that the queue or exchange should be
     * deleted when no clients are connected to the given queue or exchange.
     *
     * @var int
     */
    public const IFUNUSED = 512;

    /**
     * When publishing a message, the message must be routed to a valid queue. If it is not, an error will be returned.
     *
     * @var int
     */
    public const MANDATORY = 1024;

    /**
     * When publishing a message, mark this message for immediate processing by the broker. (High priority message.)
     *
     * @var int
     */
    public const IMMEDIATE = 2048;

    /**
     * If set during a call to {@link Queue::ack()}, the delivery tag is treated as "up to and including", so that multiple
     * messages can be acknowledged with a single method. If set to zero, the delivery tag refers to a single message.
     * If the MULTIPLE flag is set, and the delivery tag is zero, this indicates acknowledgement of all outstanding
     * messages.
     *
     * @var int
     */
    public const MULTIPLE = 4096;

    /**
     * If set during a call to {@link Exchange::bind()}, the server will not respond to the method.The client should not wait
     * for a reply method. If the server could not complete the method it will raise a channel or connection exception.
     *
     * @var int
     */
    public const NOWAIT = 8192;

    /**
     * If set during a call to {@link Queue::nack()}, the message will be placed back to the queue.
     *
     * @var int
     */
    public const REQUEUE = 16384;

    /**
     * If set during a call to {@link Queue::consume()}, the loop returns as soon as no further message is available
     * instead of waiting for the read timeout and throwing an {@link QueueException}.
     *
     * Non-blocking between messages only: a message already being received is read to completion, headers and body awaited
     * without timeout. The loop also keeps consuming while messages keep arriving, so one call may deliver many.
     *
     * @var int
     */
    public const NB_CONSUME = 32768;

    private function __construct()
    {
    }
}
