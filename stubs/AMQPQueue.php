<?php

use AMQP\Queue;

class_alias(Queue::class, 'AMQPQueue');

if (false) {
    /**
     * @deprecated 3.0.0 Use AMQP\Queue instead, the alias will be removed in 4.0
     */
    class AMQPQueue extends Queue
    {
    }
}
