<?php

namespace AMQP\Values;

use AMQP\Exceptions\ValueException;

/**
 * stub class representing AMQP\Values\LongString from pecl-amqp
 *
 * The AMQP long string field type, tag "S". Publishing a string writes this type.
 *
 * @implements Value<self>
 */
final readonly class LongString implements Value
{
    private string $value;

    /**
     * @throws ValueException If the string exceeds 4 GiB.
     */
    public function __construct(string $value)
    {
    }

    public function getValue(): string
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
