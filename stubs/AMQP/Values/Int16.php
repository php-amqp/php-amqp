<?php

namespace AMQP\Values;

use AMQP\Exceptions\ValueException;

/**
 * stub class representing AMQP\Values\Int16 from pecl-amqp
 *
 * The AMQP 16-bit signed integer field type, tag "s".
 *
 * @implements Value<self>
 */
final readonly class Int16 implements Value
{
    /**
     * The smallest value of the type.
     *
     * @var int
     */
    public const MIN = -32768;

    /**
     * The largest value of the type.
     *
     * @var int
     */
    public const MAX = 32767;

    private int $value;

    /**
     * @throws ValueException If the value is outside -32768 to 32767.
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
