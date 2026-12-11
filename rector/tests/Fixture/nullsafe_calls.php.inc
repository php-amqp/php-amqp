<?php

function migrate(?AMQPQueue $queue, ?\AMQP\Exchange $exchange): void
{
    $queue?->get(AMQP_AUTOACK);
    $queue?->setFlags(AMQP_DURABLE | AMQP_EXCLUSIVE);
    $exchange?->publish('body', null, AMQP_MANDATORY);
}
?>
-----
<?php

function migrate(?\AMQP\Queue $queue, ?\AMQP\Exchange $exchange): void
{
    $queue?->get(\AMQP\Flags\AutoAck::Flag);
    $queue?->setFlags(\AMQP\Flags\Durable::Flag | \AMQP\Flags\Exclusive::Flag);
    $exchange?->publish('body', null, \AMQP\Flags\Mandatory::Flag);
}
?>
