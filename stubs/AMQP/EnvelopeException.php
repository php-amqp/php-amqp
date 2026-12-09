<?php

namespace AMQP;

/**
 * stub class representing AMQP\EnvelopeException from pecl-amqp
 */
class EnvelopeException extends Exception
{
    private Envelope $envelope;

    public function getEnvelope(): Envelope
    {
    }
}
