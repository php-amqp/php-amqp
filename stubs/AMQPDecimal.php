<?php

use AMQP\Decimal;

class_alias(Decimal::class, 'AMQPDecimal');

if (false) {
    /**
     * @deprecated 3.0.0 Use AMQP\Decimal instead, the alias will be removed in 4.0
     */
    class AMQPDecimal
    {
    }
}
