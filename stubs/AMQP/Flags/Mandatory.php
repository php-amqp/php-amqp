<?php

namespace AMQP\Flags;

/**
 * Messages that cannot be routed to a queue are returned to the publisher instead of being dropped.
 */
enum Mandatory implements PublishFlags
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
