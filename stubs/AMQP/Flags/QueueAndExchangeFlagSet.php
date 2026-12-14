<?php

namespace AMQP\Flags;

/**
 * Several flags combined with |, ^ or &, accepted by every method accepting all of them.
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

    /**
     * @return list<Flag> Constituent flags in declaration order.
     */
    public function toArray(): array
    {
    }

    public function __serialize(): array
    {
    }

    public function __unserialize(array $data): void
    {
    }
}
