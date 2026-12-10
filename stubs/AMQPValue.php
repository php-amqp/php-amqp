<?php

use AMQP\Values\Value;

class_alias(Value::class, 'AMQPValue');

if (false) {
    /**
     * @template-covariant T of bool|int|float|string|null|array<array-key, mixed>|Value
     * @extends Value<T>
     * @deprecated 3.0.0 Use AMQP\Values\Value instead, the alias will be removed in 4.0
     */
    interface AMQPValue extends Value
    {
    }
}
