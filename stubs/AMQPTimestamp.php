<?php

use AMQP\Timestamp;

class_alias(Timestamp::class, 'AMQPTimestamp');

if (false) {
    /**
     * @deprecated 3.0.0 Use AMQP\Timestamp instead, the alias will be removed in 4.0
     */
    class AMQPTimestamp
    {
    }
}
