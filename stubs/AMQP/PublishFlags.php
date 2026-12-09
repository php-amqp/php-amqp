<?php

namespace AMQP;

/**
 * Flags for {@link Exchange::publish()}, combine them with "|"
 */
final class PublishFlags
{
    /**
     * No flags.
     *
     * @var int
     */
    public const NOPARAM = 0;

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

    private function __construct()
    {
    }
}
