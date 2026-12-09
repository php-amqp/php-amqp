<?php

use AMQP\Exception;

class_alias(Exception::class, 'AMQPException');

if (false) {
    /**
     * @deprecated 3.0.0 Use AMQP\Exception instead, the alias will be removed in 4.0
     */
    class AMQPException extends Exception
    {
    }
}
