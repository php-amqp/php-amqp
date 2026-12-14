<?php

namespace AMQP\Values;

use AMQP\Exceptions\ValueException;

/**
 * stub class representing AMQP\Values\Int64 from pecl-amqp
 *
 * The AMQP 64-bit signed integer field type, tag "l". Publishing an int writes this type.
 *
 * @implements Value<self>
 */
final readonly class Int64 implements Value
{
    /**
     * The smallest value of the type. "-9223372036854775808" on 32-bit PHP.
     *
     * @var int|numeric-string
     */
    public const MIN = PHP_INT_MIN;

    /**
     * The largest value of the type. "9223372036854775807" on 32-bit PHP.
     *
     * @var int|numeric-string
     */
    public const MAX = PHP_INT_MAX;

    private int $value;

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
