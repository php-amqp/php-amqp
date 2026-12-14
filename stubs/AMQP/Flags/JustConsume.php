<?php

namespace AMQP\Flags;

/**
 * Queue::consume() does not send basic.consume but only dispatches messages of consumers started before.
 * All other flags except NonBlocking are ignored. This flag only changes the behavior of the extension, it is not part of
 * the protocol.
 */
enum JustConsume implements ConsumeFlags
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
