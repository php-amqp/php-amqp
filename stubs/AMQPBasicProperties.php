<?php

use AMQP\BasicProperties;

class_alias(BasicProperties::class, 'AMQPBasicProperties');

if (false) {
    /**
     * @deprecated 3.0.0 Use AMQP\BasicProperties instead, the alias will be removed in 4.0
     */
    readonly class AMQPBasicProperties extends BasicProperties
    {
    }
}
