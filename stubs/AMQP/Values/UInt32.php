<?php

namespace AMQP\Values;

use AMQP\Exceptions\ValueException;

/**
 * stub class representing AMQP\Values\UInt32 from pecl-amqp
 *
 * The AMQP 32-bit unsigned integer field type, tag "i". On 32-bit PHP, values beyond PHP_INT_MAX are
 * not supported.
 *
 * @implements Value<self>
 */
final readonly class UInt32 implements Value
{
    private int $value;

    /**
     * @throws ValueException If the value is outside 0 to 4294967295.
     */
    public function __construct(int $value)
    {
    }

    public function getValue(): int
    {
    }

    public function toAmqpValue()
    {
    }

    /**
     * @return array<string, mixed>
     */
    public function __serialize(): array
    {
    }

    /**
     * @param array<string, mixed> $data
     *
     * @throws ValueException If the value does not fit the type.
     */
    public function __unserialize(array $data): void
    {
    }
}
