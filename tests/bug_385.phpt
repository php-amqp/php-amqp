--TEST--
#385 Testing consumer cleared on cancel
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

$channel  = new AMQP\Channel($cnn);
$exchange = new AMQP\Exchange($channel);

$queue = new AMQP\Queue($channel);
$queue->declareQueue();

// Asynchronously consuming
$queue->consume(null, AMQP\Flags\None::Flag, 'someid');

// Showing that current consumer tag is from last consume call
echo $queue->getConsumerTag() ?? 'none';

echo PHP_EOL;

// Cancel by a different consumer tag than the latest one -> expecting the consumer tag to not clear
$queue->cancel('someotherid');

echo $queue->getConsumerTag() ?? 'none';

echo PHP_EOL;

// Cancel by consumer tag -> expecting the current consumer tag to clear
$queue->cancel('someid');

// Current consumer tag should be null as consumer has been cancelled
echo $queue->getConsumerTag() ?? 'none';
?>
--EXPECTF--
someid
someid
none
