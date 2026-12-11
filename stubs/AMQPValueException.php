<?php

use AMQP\Exceptions\ValueException;

class_alias(ValueException::class, 'AMQPValueException');

if (false) {
    /**
     * @deprecated 3.0.0 Use AMQP\Exceptions\ValueException instead, the alias will be removed in 4.0
     */
    class AMQPValueException extends ValueException
    {
    }
}
