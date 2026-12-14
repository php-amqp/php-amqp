<?php

namespace AMQP\Flags;

/**
 * Passive queues and exchanges are not declared, the broker raises an error if they do not exist.
 */
enum Passive implements QueueFlags, ExchangeFlags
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
