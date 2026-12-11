<?php

use AMQP\ConnectionIO;

class_alias(ConnectionIO::class, 'AMQPConnectionIO');

if (false) {
    /**
     * @deprecated 3.0.0 Use AMQP\ConnectionIO instead, the alias will be removed in 4.0
     */
    class AMQPConnectionIO
    {
    }
}
