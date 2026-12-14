<?php

namespace AMQP\Values;

use AMQP\Exceptions\ValueException;

/**
 * stub class representing AMQP\Values\Bytes from pecl-amqp
 *
 * The AMQP byte array field type, tag "x".
 *
 * The bytes are kept as they are, publishing a plain string never writes this type.
 *
 * @implements Value<self>
 */
final readonly class Bytes implements Value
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
