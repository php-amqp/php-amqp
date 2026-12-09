<?php

use AMQP\ConnectionException;

class_alias(ConnectionException::class, 'AMQPConnectionException');

if (false) {
    /**
     * @deprecated 3.0.0 Use AMQP\ConnectionException instead, the alias will be removed in 4.0
     */
    class AMQPConnectionException extends ConnectionException
    {
    }
}
