<?php

namespace AMQP\Values;

use AMQP\Exceptions\ValueException;

/**
 * stub class representing AMQP\Values\Int8 from pecl-amqp
 *
 * The AMQP 8-bit signed integer field type, tag "b".
 *
 * @implements Value<self>
 */
final readonly class Int8 implements Value
{
    /**
     * The smallest value of the type.
     *
     * @var int
     */
    public const MIN = -128;

    /**
     * The largest value of the type.
     *
     * @var int
     */
    public const MAX = 127;

    private int $value;

    /**
     * @throws ValueException If the value is outside -128 to 127.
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
