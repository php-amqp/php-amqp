<?php

namespace App;

use AMQPQueue as LegacyQueue;
use AMQPChannel, Psr\Log\LoggerInterface;
use AMQP\Envelope;
use function strlen;

function consume(AMQPChannel $channel, LoggerInterface $logger): ?Envelope
{
    return (new LegacyQueue($channel))->get() ?: null;
}
-----
<?php

namespace App;

use Psr\Log\LoggerInterface;
use AMQP\Envelope;
use function strlen;

function consume(\AMQP\Channel $channel, LoggerInterface $logger): ?Envelope
{
    return (new \AMQP\Queue($channel))->get() ?: null;
}
