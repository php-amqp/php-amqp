<?php

function migrate(AMQPQueue $queue, $unknown): int
{
    // Used as ints, or mixed with a flag without replacement: left for the deprecation warning
    $flags = AMQP_DURABLE | AMQP_EXCLUSIVE;
    $queue->setFlags($flags);
    $queue->publish('body', null, AMQP_MANDATORY | AMQP_IMMEDIATE);
    $unknown->bind(AMQP_DURABLE);

    return $queue->getFlags() & AMQP_PASSIVE;
}
-----
<?php

function migrate(\AMQP\Queue $queue, $unknown): int
{
    // Used as ints, or mixed with a flag without replacement: left for the deprecation warning
    $flags = AMQP_DURABLE | AMQP_EXCLUSIVE;
    $queue->setFlags($flags);
    $queue->publish('body', null, AMQP_MANDATORY | AMQP_IMMEDIATE);
    $unknown->bind(AMQP_DURABLE);

    return $queue->getFlags() & AMQP_PASSIVE;
}
