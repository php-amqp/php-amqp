<?php

namespace AMQP\Flags;

/**
 * The broker considers messages acknowledged once delivered.
 */
enum AutoAck implements ConsumeFlags, GetFlags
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
