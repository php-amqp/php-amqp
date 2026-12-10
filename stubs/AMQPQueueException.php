<?php

use AMQP\Exceptions\QueueException;

class_alias(QueueException::class, 'AMQPQueueException');

if (false) {
    /**
     * @deprecated 3.0.0 Use AMQP\Exceptions\QueueException instead, the alias will be removed in 4.0
     */
    class AMQPQueueException extends QueueException
    {
    }
}
