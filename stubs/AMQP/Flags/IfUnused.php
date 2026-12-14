<?php

namespace AMQP\Flags;

/**
 * The queue or exchange is only deleted if it has no consumers or bindings.
 */
enum IfUnused implements QueueDeleteFlags, ExchangeDeleteFlags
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
