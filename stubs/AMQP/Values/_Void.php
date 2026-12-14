<?php

namespace AMQP\Values;

/**
 * stub class representing AMQP\Values\_Void from pecl-amqp
 *
 * The AMQP void field type, tag "V". Publishing null writes this type. PHP reserves the name Void, hence the underscore.
 *
 * @implements Value<self>
 */
final readonly class _Void implements Value
{
    public function __construct()
    {
    }

    public function getValue(): null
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
     */
    public function __unserialize(array $data): void
    {
    }
}
