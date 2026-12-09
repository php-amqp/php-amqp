<?php

namespace AMQP;

/**
 * Interface representing AMQP values
 */
interface Value
{
    /**
     * @return bool|int|float|string|null|array|Value|Decimal|Timestamp
     */
    public function toAmqpValue();
}
