<?php

namespace AMQP\Values;

use AMQP\Exceptions\ValueException;

/**
 * stub class representing AMQP\Values\Boolean from pecl-amqp
 *
 * The AMQP boolean field type, tag "t". Publishing a bool writes this type.
 *
 * @implements Value<self>
 */
final readonly class Boolean implements Value
{
    private bool $value;

    public function __construct(bool $value)
    {
    }

    public function getValue(): bool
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
