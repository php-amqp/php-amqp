<?php

namespace AMQP\Values;

use AMQP\Exceptions\ValueException;

/**
 * stub class representing AMQP\Values\UInt64 from pecl-amqp
 *
 * The AMQP 64-bit unsigned integer field type, tag "L".
 *
 * Values beyond PHP_INT_MAX are strings of decimal digits. RabbitMQ reads the tag as signed and forwards the
 * field as Int64.
 *
 * @implements Value<self>
 */
final readonly class UInt64 implements Value
{
    /**
     * The smallest value of the type.
     *
     * @var int
     */
    public const MIN = 0;

    /**
     * The largest value of the type. Exceeds PHP_INT_MAX, hence a string of decimal digits.
     *
     * @var numeric-string
     */
    public const MAX = '18446744073709551615';

    private int|string $value;

    /**
     * @param int|numeric-string $value
     *
     * @throws ValueException If the value is outside 0 to 18446744073709551615.
     */
    public function __construct(int|string $value)
    {
    }

    /**
     * @return int|numeric-string
     */
    public function getValue(): int|string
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
