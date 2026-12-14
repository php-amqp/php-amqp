<?php

namespace AMQP\Flags;

/**
 * Queues are deleted when their last consumer unsubscribes, exchanges when their last binding is removed. Neither is
 * deleted before it had a consumer or binding.
 */
enum AutoDelete implements QueueFlags, ExchangeFlags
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
