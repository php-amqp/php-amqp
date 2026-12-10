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
     * Restores an unserialized object, also from data serialized by 2.x under the deprecated class name.
     */
    public function __unserialize(array $data): void
    {
    }
}
