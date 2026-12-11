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

    private float $timestamp;

    /**
     * @throws ValueException
     */
    public function __construct(float $timestamp)
    {
    }

    public function __toString(): string
    {
    }

    public function getTimestamp(): float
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
