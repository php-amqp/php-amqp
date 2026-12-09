<?php

namespace AMQP;

/**
 * Flags for {@link Exchange::setFlags()}, combine them with "|"
 */
final class ExchangeFlags
{
    /**
     * No flags.
     *
     * @var int
     */
    public const NOPARAM = 0;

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

    private function __construct()
    {
    }
}
