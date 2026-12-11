<?php

function migrate(\Psr\SimpleCache\CacheInterface $cache, $repository, AMQPQueue $queue, AMQPExchange $exchange): void
{
    // Methods of other classes sharing a name keep their arguments
    $cache->get(null);
    $cache->delete(AMQP_IFUNUSED);
    $repository->publish('body', 'key', null);

    $queue->get(flags: AMQP_AUTOACK);
    $queue->consume(null, consumerTag: 'tag', flags: null);
    $exchange->publish('body', flags: AMQP_MANDATORY);
    $exchange->delete('name');
}
-----
<?php

function migrate(\Psr\SimpleCache\CacheInterface $cache, $repository, \AMQP\Queue $queue, \AMQP\Exchange $exchange): void
{
    // Methods of other classes sharing a name keep their arguments
    $cache->get(null);
    $cache->delete(AMQP_IFUNUSED);
    $repository->publish('body', 'key', null);

    $queue->get(flags: \AMQP\Flags\AutoAck::Flag);
    $queue->consume(null, consumerTag: 'tag', flags: \AMQP\Flags\None::Flag);
    $exchange->publish('body', flags: \AMQP\Flags\Mandatory::Flag);
    $exchange->delete('name');
}
