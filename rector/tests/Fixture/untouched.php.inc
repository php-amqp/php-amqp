<?php

function untouched(\AMQPConnection $connection, \AMQP\Queue $queue): void
{
    echo AMQP_EXTENSION_VERSION, AMQP_OS_SOCKET_TIMEOUT_ERRNO, PHP_AMQP_MAX_CHANNELS, AMQP_NOWAIT;
    $queue->setFlags(\AMQP\QueueFlags::DURABLE);
    class_exists('AMQPQueue');
}
