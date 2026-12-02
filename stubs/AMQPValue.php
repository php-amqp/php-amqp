<?php

/**
 * Interface representing AMQP values
 */
interface AMQPValue
{
    /**
     * @return bool|int|float|string|null|array|AMQPValue|AMQPDecimal|AMQPTimestamp
     */
    public function toAmqpValue();
}
