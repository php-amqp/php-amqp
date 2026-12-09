<?php

use AMQP\Exchange;

class_alias(Exchange::class, 'AMQPExchange');

if (false) {
    /**
     * @deprecated 3.0.0 Use AMQP\Exchange instead, the alias will be removed in 4.0
     */
    class AMQPExchange extends Exchange
    {
    }
}
