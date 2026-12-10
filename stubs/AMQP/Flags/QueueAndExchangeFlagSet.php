<?php

namespace AMQP\Flags;

/**
 * Several flags combined with |, ^ or &, accepted by every method accepting all of them. Created by combining flags only.
 */
final class QueueAndExchangeFlagSet implements QueueFlags, ExchangeFlags
{
    private function __construct()
    {
    }

    /**
     * Whether all flags of the given flag are set
     */
    public function has(Flag $flag): bool
    {
    }
}
