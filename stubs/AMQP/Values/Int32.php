<?php

namespace AMQP\Values;

use AMQP\Exceptions\ValueException;

/**
 * stub class representing AMQP\Values\Int32 from pecl-amqp
 *
 * The AMQP 32-bit signed integer field type, tag "I".
 *
 * @implements Value<self>
 */
final readonly class Int32 implements Value
{
    /**
     * The smallest value of the type.
     *
     * @var int
     */
    public const MIN = -2147483648;

    /**
     * The largest value of the type.
     *
     * @var int
     */
    public const MAX = 2147483647;

    private int $value;

    /**
     * @throws ValueException If the value is outside -2147483648 to 2147483647.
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
