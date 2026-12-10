<?php

function migrate(AMQPExchange $exchange, AMQPQueue $queue): void
{
    $exchange->setFlags(AMQP_DURABLE | AMQP_AUTODELETE);
    $exchange->publish('body', 'key', AMQP_NOPARAM);
    $exchange->delete('name', AMQP_NOPARAM);

    $queue->setFlags(AMQP_DURABLE | AMQP_PASSIVE);
    $queue->consume(null, AMQP_NOPARAM);
    $queue->get(AMQP_NOPARAM);
    $queue->ack(1, AMQP_NOPARAM);
    $queue->nack(1, AMQP_NOPARAM);
    $queue->reject(1, AMQP_NOPARAM);
    $queue->delete(AMQP_NOPARAM);
}
-----
<?php

function migrate(\AMQP\Exchange $exchange, \AMQP\Queue $queue): void
{
    $exchange->setFlags(\AMQP\ExchangeFlags::DURABLE | \AMQP\ExchangeFlags::AUTODELETE);
    $exchange->publish('body', 'key', \AMQP\PublishFlags::NOPARAM);
    $exchange->delete('name', \AMQP\DeleteFlags::NOPARAM);

    $queue->setFlags(\AMQP\QueueFlags::DURABLE | \AMQP\QueueFlags::PASSIVE);
    $queue->consume(null, \AMQP\ConsumeFlags::NOPARAM);
    $queue->get(\AMQP\ConsumeFlags::NOPARAM);
    $queue->ack(1, \AMQP\AckFlags::NOPARAM);
    $queue->nack(1, \AMQP\AckFlags::NOPARAM);
    $queue->reject(1, \AMQP\AckFlags::NOPARAM);
    $queue->delete(\AMQP\DeleteFlags::NOPARAM);
}
