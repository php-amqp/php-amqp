<?php

namespace AMQP\Values;

use AMQP\Exceptions\ValueException;

/**
 * stub class representing AMQP\Values\FieldArray from pecl-amqp
 *
 * The AMQP field array type, tag "A". Publishing a list writes this type.
 *
 * @implements Value<self>
 */
final readonly class FieldArray implements Value
{
    /**
     * @var list<Value>
     */
    private array $value;

    /**
     * @param array<mixed> $values Plain values get the type publishing them would, value objects of a field type keep
     *                             theirs. The keys are dropped.
     *
     * @throws ValueException If a value is not supported.
     */
    public function __construct(array $values = [])
    {
    }

    /**
     * @return list<Value> The values as value objects of their field types.
     */
    public function getValue(): array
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
     * @throws ValueException If a value is not a value object of a field type.
     */
    public function __unserialize(array $data): void
    {
    }
}
