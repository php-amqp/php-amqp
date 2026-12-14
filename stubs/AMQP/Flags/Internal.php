<?php

namespace AMQP\Flags;

/**
 * Internal exchanges cannot be published to directly, only through exchange to exchange bindings.
 */
enum Internal implements ExchangeFlags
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
