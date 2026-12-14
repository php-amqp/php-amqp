--TEST--
AMQPChannel::close
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (!getenv("PHP_AMQP_HOST")) print "skip PHP_AMQP_HOST environment variable is not set";
?>
--INI--
auto_prepend_file={PWD}/_legacy_connection.php.inc
--FILE--
<?php
$time = microtime(true);

$cnn_1 = new AMQPConnection();
$cnn_1->setHost(getenv('PHP_AMQP_HOST'));
$cnn_1->connect();

$channel_1 = new AMQP\Channel($cnn_1);
$channel_1->setPrefetchCount(5);

$exchange_1 = new AMQP\Exchange($channel_1);
$exchange_1->setType(AMQP\ExchangeType::Topic);
$exchange_1->setName('test_' . $time);
$exchange_1->setFlags(AMQP\Flags\AutoDelete::Flag);
$exchange_1->declareExchange();

$queue_1 = new AMQP\Queue($channel_1);
$queue_1->setName('test_' . $time);
$queue_1->setFlags(AMQP\Flags\Durable::Flag);
$queue_1->declareQueue();

$queue_1->bind($exchange_1->getName(), 'test');

$messages_count = 0;

while ($messages_count++ < 3) {
    $exchange_1->publish('test message #' . $messages_count, 'test');
}

$msg = $queue_1->get();
echo $msg->getBody(), PHP_EOL;

echo 'connected: ', var_export($channel_1->isConnected(), true), PHP_EOL;
$channel_1->close();
echo 'connected: ', var_export($channel_1->isConnected(), true), PHP_EOL;

try {
  $queue_1->get();
} catch (AMQP\Exceptions\ChannelException $e) {
    echo get_class($e), "({$e->getCode()}): " . $e->getMessage(), PHP_EOL;
}

$channel_1->close();
echo 'connected: ', var_export($channel_1->isConnected(), true), PHP_EOL;

?>
--EXPECT--
test message #1
connected: true
connected: false
AMQP\Exceptions\ChannelException(0): Could not get messages from queue. No channel available.
connected: false
