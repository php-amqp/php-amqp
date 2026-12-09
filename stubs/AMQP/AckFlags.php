<?php

namespace AMQP;

/**
 * Flags for {@link Queue::ack()}, {@link Queue::nack()} and {@link Queue::reject()}, combine them with "|"
 */
final class AckFlags
{
    /**
     * No flags.
     *
     * @var int
     */
    public const NOPARAM = 0;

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
     * If set during a call to {@link Queue::nack()}, the message will be placed back to the queue.
     *
     * @var int
     */
    public const REQUEUE = 16384;

    private function __construct()
    {
    }
}
