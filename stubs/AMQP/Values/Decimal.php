<?php

namespace AMQP\Values;

use AMQP\Exceptions\ValueException;

/**
 * stub class representing AMQP\Values\Decimal from pecl-amqp
 *
 * @implements Value<self>
 */
final readonly class Decimal implements Value
{
    /**
     * @var int
     */
    public const EXPONENT_MIN = 0;

    /**
     * @var int
     */
    public const EXPONENT_MAX = 255;

    /**
     * @var int
     */
    public const SIGNIFICAND_MIN = 0;

    /**
     * On 32-bit PHP, where 4294967295 is not an int, this is PHP_INT_MAX instead.
     *
     * @var int
     */
    public const SIGNIFICAND_MAX = 4294967295;

    private int $exponent;

    private int $significand;

    /**
     * @throws ValueException
     */
    public function __construct(int $exponent, int $significand)
    {
    }

    public function getExponent(): int
    {
    }

    public function getSignificand(): int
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
