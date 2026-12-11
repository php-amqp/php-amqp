<?php

function migrate(AMQPExchange $exchange, AMQPQueue $queue, $envelope): void
{
    $exchange->setFlags(AMQP_DURABLE | AMQP_AUTODELETE | AMQP_INTERNAL);
    $exchange->publish('body', 'key', AMQP_MANDATORY, ['delivery_mode' => AMQP_DELIVERY_MODE_PERSISTENT]);
    $exchange->publish('body', 'key', null);
    $exchange->delete('name', AMQP_IFUNUSED);

    $queue->setFlags(AMQP_DURABLE | AMQP_PASSIVE | AMQP_EXCLUSIVE);
    $queue->consume(null, AMQP_AUTOACK | AMQP_NOLOCAL);
    $queue->consume(null, AMQP_JUST_CONSUME | AMQP_NB_CONSUME, 'tag');
    $queue->get(AMQP_NOPARAM);
    $queue->get(null);
    $queue->ack($envelope->getDeliveryTag(), AMQP_MULTIPLE);
    $queue->nack(1, AMQP_REQUEUE | AMQP_MULTIPLE);
    $queue->reject(1, null);
    $queue->delete(AMQP_IFUNUSED | AMQP_IFEMPTY);
}
-----
<?php

function migrate(\AMQP\Exchange $exchange, \AMQP\Queue $queue, $envelope): void
{
    $exchange->setFlags(\AMQP\Flags\Durable::Flag | \AMQP\Flags\AutoDelete::Flag | \AMQP\Flags\Internal::Flag);
    $exchange->publish('body', 'key', \AMQP\Flags\Mandatory::Flag, ['delivery_mode' => \AMQP\DeliveryMode::Persistent->value]);
    $exchange->publish('body', 'key', \AMQP\Flags\None::Flag);
    $exchange->delete('name', \AMQP\Flags\IfUnused::Flag);

    $queue->setFlags(\AMQP\Flags\Durable::Flag | \AMQP\Flags\Passive::Flag | \AMQP\Flags\Exclusive::Flag);
    $queue->consume(null, \AMQP\Flags\AutoAck::Flag | \AMQP\Flags\NoLocal::Flag);
    $queue->consume(null, \AMQP\Flags\JustConsume::Flag | \AMQP\Flags\NonBlocking::Flag, 'tag');
    $queue->get(\AMQP\Flags\None::Flag);
    $queue->get(\AMQP\Flags\None::Flag);
    $queue->ack($envelope->getDeliveryTag(), \AMQP\Flags\Multiple::Flag);
    $queue->nack(1, \AMQP\Flags\Requeue::Flag | \AMQP\Flags\Multiple::Flag);
    $queue->reject(1, \AMQP\Flags\None::Flag);
    $queue->delete(\AMQP\Flags\IfUnused::Flag | \AMQP\Flags\IfEmpty::Flag);
}
