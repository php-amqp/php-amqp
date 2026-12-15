--TEST--
AMQPChannel rejects prefetch sizes above 4294967295
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (!getenv("PHP_AMQP_HOST")) print "skip PHP_AMQP_HOST environment variable is not set";
elseif (PHP_INT_SIZE < 8) print "skip 64-bit only, no 32-bit int exceeds the prefetch size limit";
?>
--INI--
auto_prepend_file={PWD}/_legacy_connection.php.inc
--FILE--
<?php
$cnn = new AMQPConnection();
$cnn->setHost(getenv('PHP_AMQP_HOST'));
$cnn->connect();
$ch = new AMQP\Channel($cnn);
$ch->qos(0, 10);

foreach ([
    fn () => $ch->setPrefetchSize(4294967296),
    fn () => $ch->setPrefetchSize(PHP_INT_MAX),
    fn () => $ch->setGlobalPrefetchSize(4294967296),
    fn () => $ch->setGlobalPrefetchSize(PHP_INT_MAX),
    fn () => $ch->qos(4294967296, 10, true),
] as $call) {
    try {
        $call();
    } catch (AMQP\Exceptions\Exception $e) {
        echo get_class($e), ": ", $e->getMessage(), "\n";
    }
}

var_dump($ch->getPrefetchSize(), $ch->getPrefetchCount(), $ch->getGlobalPrefetchSize(), $ch->getGlobalPrefetchCount());
?>
==DONE==
--EXPECT--
AMQP\Exceptions\ConnectionException: Parameter 'prefetchSize' must be between 0 and 4294967295.
AMQP\Exceptions\ConnectionException: Parameter 'prefetchSize' must be between 0 and 4294967295.
AMQP\Exceptions\ConnectionException: Parameter 'globalPrefetchSize' must be between 0 and 4294967295.
AMQP\Exceptions\ConnectionException: Parameter 'globalPrefetchSize' must be between 0 and 4294967295.
AMQP\Exceptions\ConnectionException: Parameter 'prefetchSize' must be between 0 and 4294967295.
int(0)
int(10)
int(0)
int(0)
==DONE==
