<?php

namespace AMQP;

/**
 * Flags for {@link Queue::consume()} and {@link Queue::get()}, combine them with "|"
 */
final class ConsumeFlags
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
