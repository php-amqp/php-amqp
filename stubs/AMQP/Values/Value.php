<?php

namespace AMQP\Values;

/**
 * Interface representing AMQP values
 *
 * @template-covariant T of bool|int|float|string|null|array<array-key, mixed>|Value
 */
interface Value
{
    /**
     * @return T
     */
    public function toAmqpValue();
}
