<?php

namespace AMQP\Flags;

/**
 * A flag or a combination of flags. Combine flags with |, remove flags with & ~, and check them with has() or &:
 *
 *     $flags = Durable::Flag | Exclusive::Flag;
 *     $flags &= ~Exclusive::Flag;
 *     $flags->has(Durable::Flag);
 *
 * Every combination of flags is a single object, so equal combinations are identical (===). Combining flags no method
 * accepts together throws a TypeError. Only the flags of the extension implement this interface.
 */
interface Flag
{
    /**
     * Whether all flags of the given flag are set
     */
    public function has(Flag $flag): bool;
}
