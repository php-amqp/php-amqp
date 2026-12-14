<?php

namespace AMQP\Flags;

/**
 * No flags, accepted by every method taking flags. It is the default of all flag parameters and the result of
 * combinations without any flag left, e.g. Durable::Flag & Exclusive::Flag. It is false in a boolean context.
 */
enum None implements QueueFlags, ExchangeFlags, ConsumeFlags, GetFlags, AckFlags, NackFlags, RejectFlags, QueueDeleteFlags, ExchangeDeleteFlags, PublishFlags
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
