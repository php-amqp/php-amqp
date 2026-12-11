<?php

use AMQP\Envelope;

class_alias(Envelope::class, 'AMQPEnvelope');

if (false) {
    /**
     * @deprecated 3.0.0 Use AMQP\Envelope instead, the alias will be removed in 4.0
     */
    readonly class AMQPEnvelope extends Envelope
    {
    }
}
