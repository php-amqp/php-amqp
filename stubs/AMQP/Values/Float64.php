<?php

namespace AMQP\Values;

use AMQP\Exceptions\ValueException;

/**
 * stub class representing AMQP\Values\Float64 from pecl-amqp
 *
 * The AMQP double precision float field type, tag "d". Publishing a float writes this type.
 *
 * @implements Value<self>
 */
final readonly class Float64 implements Value
{
    private float $value;

    public function __construct(float $value)
    {
    }

    public function getValue(): float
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
