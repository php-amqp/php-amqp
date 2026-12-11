<?php

namespace AMQP\Exceptions;

use AMQP\Envelope;

/**
 * stub class representing AMQP\Exceptions\EnvelopeException from pecl-amqp
 */
class EnvelopeException extends Exception
{
    private Envelope $envelope;

    public function getEnvelope(): Envelope
    {
    }
}
