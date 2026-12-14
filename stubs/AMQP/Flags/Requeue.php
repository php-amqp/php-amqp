<?php

namespace AMQP\Flags;

/**
 * Rejected messages are put back into the queue instead of being dropped or dead-lettered.
 */
enum Requeue implements NackFlags, RejectFlags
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
