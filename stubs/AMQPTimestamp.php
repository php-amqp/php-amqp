<?php

use AMQP\Values\Timestamp;

class_alias(Timestamp::class, 'AMQPTimestamp');

if (false) {
    /**
     * @deprecated 3.0.0 Use AMQP\Values\Timestamp instead, the alias will be removed in 4.0
     */
    class AMQPTimestamp
    {
    }
}
