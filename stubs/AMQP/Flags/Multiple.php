<?php

namespace AMQP\Flags;

/**
 * The delivery tag is treated as "up to and including", acknowledging or rejecting all messages before it too.
 */
enum Multiple implements AckFlags, NackFlags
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
