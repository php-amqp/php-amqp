<?php

namespace AMQP\Values;

use AMQP\Exceptions\ValueException;

/**
 * stub class representing AMQP\Values\UInt8 from pecl-amqp
 *
 * The AMQP 8-bit unsigned integer field type, tag "B".
 *
 * @implements Value<self>
 */
final readonly class UInt8 implements Value
{
    /**
     * The smallest value of the type.
     *
     * @var int
     */
    public const MIN = 0;

    /**
     * The largest value of the type.
     *
     * @var int
     */
    public const MAX = 255;

    private int $value;

    /**
     * @throws ValueException If the value is outside 0 to 255.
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
