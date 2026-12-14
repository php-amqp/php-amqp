<?php

namespace AMQP\Flags;

/**
 * Queue::consume() returns as soon as no further message is available instead of waiting for the read timeout
 * and throwing a QueueException. A message already being received is read to completion, and the loop keeps consuming
 * while messages keep arriving. This flag only changes the behavior of the extension, it is not part of the protocol.
 */
enum NonBlocking implements ConsumeFlags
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
