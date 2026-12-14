<?php

namespace AMQP\Flags;

/**
 * All flags except the given ones, the result of ~. It can only be combined with & to remove flags, e.g.
 * $flags & ~Durable::Flag, and is not accepted by any method.
 */
final class Complement
{
    private function __construct()
    {
    }

    /**
     * @return list<Flag> Excluded flags in declaration order.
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
