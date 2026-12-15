--TEST--
AMQPQueue::consume() - closing the channel inside the callback throws instead of crashing
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (!getenv("PHP_AMQP_HOST")) print "skip PHP_AMQP_HOST environment variable is not set";
?>
--INI--
auto_prepend_file={PWD}/_legacy_connection.php.inc
--FILE--
<?php
$cnn = new AMQPConnection();
$cnn->setHost(getenv('PHP_AMQP_HOST'));
$cnn->connect();

$channel = new AMQP\Channel($cnn);

$queue = new AMQP\Queue($channel);
$queue->setName('consume-close-' . bin2hex(random_bytes(16)));
$queue->setFlags(AMQP\Flags\AutoDelete::Flag);
$queue->declareQueue();

$exchange = new AMQP\Exchange($channel);
$exchange->setType(AMQP\ExchangeType::Direct);
$exchange->setName('');
$exchange->publish('payload', $queue->getName());

try {
    $queue->consume(function (AMQP\Envelope $envelope, AMQP\Queue $q) use ($channel) {
        echo 'received: ', $envelope->getBody(), "\n";
        $channel->close();
        return true;
    });
    echo "consume returned\n";
} catch (AMQP\Exceptions\QueueException $e) {
    echo get_class($e), ': ', $e->getMessage(), "\n";
}
?>
--EXPECT--
received: payload
AMQP\Exceptions\QueueException: Channel was disconnected during the consume callback.
