<?php

use AMQP\Channel;

class_alias(Channel::class, 'AMQPChannel');

if (false) {
    /**
     * @deprecated 3.0.0 Use AMQP\Channel instead, the alias will be removed in 4.0
     */
    class AMQPChannel extends Channel
    {
    }
}
