<?php

use AMQP\ChannelException;

class_alias(ChannelException::class, 'AMQPChannelException');

if (false) {
    /**
     * @deprecated 3.0.0 Use AMQP\ChannelException instead, the alias will be removed in 4.0
     */
    class AMQPChannelException extends ChannelException
    {
    }
}
