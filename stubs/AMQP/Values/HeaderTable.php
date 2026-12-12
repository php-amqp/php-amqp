<?php

namespace AMQP\Values;

use AMQP\Exceptions\ValueException;
use Countable;
use Iterator;
use IteratorAggregate;

/**
 * stub class representing AMQP\Values\HeaderTable from pecl-amqp
 *
 * The AMQP field table type, tag "F". An immutable table whose fields are value objects of their field types, e.g.
 * Int8, Bytes or a nested HeaderTable. Publishing an array with a string key writes this type.
 *
 * BasicProperties::getHeaderTable() returns the headers as received. Pass a table as the headers of
 * Exchange::publish() to forward them unchanged.
 *
 * @implements Value<self>
 * @implements IteratorAggregate<string, Value>
 */
final readonly class HeaderTable implements Value, IteratorAggregate, Countable
{
    /**
     * @var array<string, Value>
     */
    private array $fields;

    /**
     * @param array<string, mixed> $fields Plain values get the type publishing them would, value objects of a field
     *                                     type keep theirs.
     *
     * @throws ValueException If a name exceeds 255 bytes or contains NUL, or a value is not supported.
     */
    public function __construct(array $fields = [])
    {
    }

    public function has(string $name): bool
    {
    }

    /**
     * @return Value|null The value object of the field type, null if the table has no such field.
     */
    public function get(string $name): ?Value
    {
    }

    /**
     * Adds or replaces a field in a copy of the table. A replaced field keeps its position.
     *
     * @param mixed $value A value object of a field type, or a plain value that gets the type publishing it would.
     *
     * @throws ValueException If the name exceeds 255 bytes or contains NUL, or the value is not supported.
     */
    public function with(string $name, mixed $value): self
    {
    }

    /**
     * Removes a field from a copy of the table.
     */
    public function without(string $name): self
    {
    }

    /**
     * Numeric names are int keys, like in any PHP array.
     *
     * @return array<string, Value>
     */
    public function getFields(): array
    {
    }

    public function count(): int
    {
    }

    /**
     * @return Iterator<string, Value>
     */
    public function getIterator(): Iterator
    {
    }

    /**
     * The AMQP field table wire format as rabbitmq-c writes it, including the 32-bit length.
     *
     * @throws ValueException If the table cannot be encoded.
     */
    public function encode(): string
    {
    }

    /**
     * Reads the format encode() writes.
     *
     * @throws ValueException If the string is not exactly one field table.
     */
    public static function decode(string $encoded): self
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
     * @throws ValueException If a field is not a value object of a field type.
     */
    public function __unserialize(array $data): void
    {
    }
}
