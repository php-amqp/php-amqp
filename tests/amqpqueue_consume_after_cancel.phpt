--TEST--
AMQPQueue::consume() requeues deliveries buffered for a cancelled consumer instead of throwing (#327)
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (!getenv("PHP_AMQP_HOST")) print "skip PHP_AMQP_HOST environment variable is not set";
?>
--INI--
auto_prepend_file={PWD}/_legacy_connection.php.inc
--FILE--
<?php
$cnn = new AMQPConnection(['read_timeout' => 5]);
$cnn->setHost(getenv('PHP_AMQP_HOST'));
$cnn->connect();

$ch = new AMQP\Channel($cnn);
$ch->qos(0, 10);

$q = new AMQP\Queue($ch);
$q->setName('queue-' . bin2hex(random_bytes(32)));
$q->setFlags(AMQP\Flags\None::Flag);
$q->declareQueue();

$ex = new AMQP\Exchange($ch);
$ex->publish('one', $q->getName());
$ex->publish('two', $q->getName());
$ex->publish('three', $q->getName());

// Takes "one", while "two" and "three" are prefetched into the local buffer
$q->consume(function (AMQP\Envelope $envelope) {
    echo 'first consumer: ', $envelope->getBody(), PHP_EOL;
    return false;
});
$firstTag = $q->getConsumerTag();

$q->cancel();
$q->purge();

$bodies = [];
$q->consume(function (AMQP\Envelope $envelope, AMQP\Queue $queue) use (&$bodies, $firstTag) {
    $bodies[] = $envelope->getBody();
    echo 'second consumer: ', $envelope->getBody(),
        ', redelivered: ', $envelope->isRedelivery() ? 'yes' : 'no',
        ', new tag: ', $envelope->getConsumerTag() !== $firstTag ? 'yes' : 'no',
        PHP_EOL;
    $queue->ack($envelope->getDeliveryTag());
    return count($bodies) < 2;
});

echo 'consumers: ', count($ch->getConsumers()), PHP_EOL;
echo 'connected: ', $cnn->isConnected() ? 'yes' : 'no', PHP_EOL;

$q->delete();
?>
--EXPECT--
first consumer: one
second consumer: two, redelivered: yes, new tag: yes
second consumer: three, redelivered: yes, new tag: yes
consumers: 1
connected: yes
