<?php

use AMQP\Exceptions\EnvelopeException;

class_alias(EnvelopeException::class, 'AMQPEnvelopeException');

if (false) {
    /**
     * @deprecated 3.0.0 Use AMQP\Exceptions\EnvelopeException instead, the alias will be removed in 4.0
     */
    class AMQPEnvelopeException extends EnvelopeException
    {
    }
}
