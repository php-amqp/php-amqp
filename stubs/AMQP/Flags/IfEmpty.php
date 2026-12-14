<?php

namespace AMQP\Flags;

/**
 * The queue is only deleted if it has no messages.
 */
enum IfEmpty implements QueueDeleteFlags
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
