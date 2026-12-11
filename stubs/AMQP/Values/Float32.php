<?php

namespace AMQP\Values;

use AMQP\Exceptions\ValueException;

/**
 * stub class representing AMQP\Values\Float32 from pecl-amqp
 *
 * The AMQP single precision float field type, tag "f". The value is rounded to single precision.
 *
 * @implements Value<self>
 */
final readonly class Float32 implements Value
{
    private float $value;

    /**
     * @throws ValueException If a finite value is beyond the single precision range.
     */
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
