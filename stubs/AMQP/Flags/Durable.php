<?php

namespace AMQP\Flags;

/**
 * Durable queues and exchanges survive a broker restart.
 */
enum Durable implements QueueFlags, ExchangeFlags
{
    case Flag;

    /**
     * Whether all flags of the given flag are set
     */
    public function has(Flag $flag): bool
    {
    }

    /**
     * @return list<Flag> Constituent flags in declaration order.
     */
    public function toArray(): array
    {
    }
}
