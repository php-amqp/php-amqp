<?php

namespace AMQP\Flags;

/**
 * A flag or a combination of flags. Combine flags with |, remove flags with & ~, and check them with has() or &:
 *
 *     $flags = Durable::Flag | Exclusive::Flag;
 *     $flags &= ~Exclusive::Flag;
 *     $flags->has(Durable::Flag);
 *
 * Operators share identical combinations within a request. Unserializing a set creates a separate object.
 * Combining flags no method accepts together throws a TypeError. Only extension flags implement this interface.
 */
interface Flag
{
    /**
     * Whether all flags of the given flag are set
     */
    public function has(Flag $flag): bool;

    /**
     * @return list<Flag> Constituent flags in declaration order.
     */
    public function toArray(): array;
}
