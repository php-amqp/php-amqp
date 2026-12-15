--TEST--
AMQPChannel - changing prefetch settings on an open channel keeps the global prefetch settings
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

$ch = new AMQP\Channel($cnn);
$ch->qos(0, 5, true);
var_dump($ch->getGlobalPrefetchCount(), $ch->getPrefetchCount());

$ch->qos(0, 3);
var_dump($ch->getGlobalPrefetchCount(), $ch->getPrefetchCount());

$ch->setPrefetchCount(7);
var_dump($ch->getGlobalPrefetchCount(), $ch->getPrefetchCount());

// Setting the prefetch size resets the prefetch count
$ch->setPrefetchSize(0);
var_dump($ch->getGlobalPrefetchCount(), $ch->getPrefetchCount(), $ch->getPrefetchSize());

// RabbitMQ does not implement prefetch sizes and closes the connection
try {
    $ch->qos(1024, 3);
} catch (AMQP\Exceptions\Exception $e) {
    echo get_class($e), '(', $e->getCode(), '): ', $e->getMessage(), PHP_EOL;
}
var_dump($cnn->isConnected());
?>
--EXPECT--
int(5)
int(3)
int(5)
int(3)
int(5)
int(7)
int(5)
int(0)
int(0)
AMQP\Exceptions\ConnectionException(540): Server connection error: 540, message: NOT_IMPLEMENTED - prefetch_size!=0 (1024)
bool(false)
