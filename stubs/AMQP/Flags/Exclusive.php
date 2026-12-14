<?php

namespace AMQP\Flags;

/**
 * Exclusive queues are used by only one connection and deleted when it closes.
 */
enum Exclusive implements QueueFlags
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
