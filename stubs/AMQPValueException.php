<?php

use AMQP\ValueException;

class_alias(ValueException::class, 'AMQPValueException');

if (false) {
    /**
     * @deprecated 3.0.0 Use AMQP\ValueException instead, the alias will be removed in 4.0
     */
    class AMQPValueException extends ValueException
    {
    }
}
