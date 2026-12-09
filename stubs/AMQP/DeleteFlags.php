<?php

namespace AMQP;

/**
 * Flags for {@link Queue::delete()} and {@link Exchange::delete()}, combine them with "|"
 */
final class DeleteFlags
{
    /**
     * No flags.
     *
     * @var int
     */
    public const NOPARAM = 0;

    /**
     * Passed to {@link Queue::delete()}, the queue is only deleted if it has no messages.
     *
     * @var int
     */
    public const IFEMPTY = 256;

    /**
     * Passed to {@link Queue::delete()} or {@link Exchange::delete()}, the queue or exchange is only deleted if it has no
     * consumers or bindings.
     *
     * @var int
     */
    public const IFUNUSED = 512;

    private function __construct()
    {
    }
}
