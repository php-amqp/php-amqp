--TEST--
AMQPConnection - transient and persistent methods refuse a connection of the other kind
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
try {
    $cnn->pconnect();
} catch (AMQP\Exceptions\Exception $e) {
    echo get_class($e), ': ', $e->getMessage(), PHP_EOL;
}
$cnn->disconnect();

$cnn->pconnect();
try {
    $cnn->reconnect();
} catch (AMQP\Exceptions\Exception $e) {
    echo get_class($e), ': ', $e->getMessage(), PHP_EOL;
}
var_dump($cnn->isConnected(), $cnn->isPersistent());

// The channel resets the prefetch count when setting the global prefetch size on an open channel
$ch = new AMQP\Channel($cnn);
$ch->setGlobalPrefetchCount(5);
$ch->setGlobalPrefetchSize(0);
var_dump($ch->getGlobalPrefetchCount(), $ch->getGlobalPrefetchSize());
$cnn->pdisconnect();
?>
--EXPECTF--
AMQP\Exceptions\ConnectionException: %s
AMQP\Exceptions\ConnectionException: %s
bool(true)
bool(true)
int(0)
int(0)
