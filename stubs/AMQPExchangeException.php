<?php

use AMQP\ExchangeException;

class_alias(ExchangeException::class, 'AMQPExchangeException');

if (false) {
    /**
     * @deprecated 3.0.0 Use AMQP\ExchangeException instead, the alias will be removed in 4.0
     */
    class AMQPExchangeException extends ExchangeException
    {
    }
}
