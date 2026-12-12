<?php

namespace AMQP\Values;

use AMQP\Exceptions\ValueException;

/**
 * stub class representing AMQP\Values\Timestamp from pecl-amqp
 *
 * @implements Value<self>
 */
final readonly class Timestamp implements Value
{
    /**
     * @var float
     */
    public const MIN = 0.0;

    /**
     * @var float
     */
    public const MAX = 18446744073709551616;

    /**
     * @var numeric-string
     */
    private string $timestamp;

    /**
     * A float is rounded down and MAX is stored as 18446744073709551615, a string must only contain decimal digits.
     * Pass a string or int to keep a value above 2^53 exact.
     *
     * @throws ValueException
     */
    public function __construct(int|float|string $timestamp)
    {
    }

    /**
     * @return numeric-string
     */
    public function __toString(): string
    {
    }

    /**
     * The exact unsigned 64-bit value as a string of decimal digits
     *
     * @return numeric-string
     */
    public function getTimestamp(): string
    {
    }

    public function toAmqpValue()
    {
    }

    /**
     * Writes the properties under their plain names. Properties added by subclasses are written as PHP writes them.
     *
     * @return array<string, mixed>
     */
    public function __serialize(): array
    {
    }

    /**
     * Restores the properties, also from data serialized by 2.x under the deprecated class name.
     *
     * @param array<string, mixed> $data
     */
    public function __unserialize(array $data): void
    {
    }
}
