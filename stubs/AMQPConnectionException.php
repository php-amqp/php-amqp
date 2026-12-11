<?php

use AMQP\Exceptions\ConnectionException;

class_alias(ConnectionException::class, 'AMQPConnectionException');

if (false) {
    /**
     * @deprecated 3.0.0 Use AMQP\Exceptions\ConnectionException instead, the alias will be removed in 4.0
     */
    class AMQPConnectionException extends ConnectionException
    {
    }
}
