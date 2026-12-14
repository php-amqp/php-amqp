<?php

namespace AMQP\Flags;

/**
 * Messages published on the same connection are not delivered to the consumer.
 */
enum NoLocal implements ConsumeFlags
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
