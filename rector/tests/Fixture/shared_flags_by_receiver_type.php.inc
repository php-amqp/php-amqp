<?php

use AMQP\Exchange;
use AMQP\Queue;

function migrate(Exchange $exchange, Queue $queue, AMQPChannel $channel): void
{
    $exchange->setFlags(AMQP_DURABLE);
    $queue->setFlags(AMQP_DURABLE);

    $declared = new AMQPQueue($channel);
    $declared->setFlags(AMQP_AUTODELETE);
}
-----
<?php

use AMQP\Exchange;
use AMQP\Queue;

function migrate(Exchange $exchange, Queue $queue, \AMQP\Channel $channel): void
{
    $exchange->setFlags(\AMQP\ExchangeFlags::DURABLE);
    $queue->setFlags(\AMQP\QueueFlags::DURABLE);

    $declared = new \AMQP\Queue($channel);
    $declared->setFlags(\AMQP\QueueFlags::AUTODELETE);
}
