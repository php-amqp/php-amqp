--TEST--
AMQPChannel::qos() rejects out of range prefetch size and count like the individual setters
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
$ch->qos(0, 10);

foreach ([[-1, 10, false], [0, 65536, false], [0, -1, true]] as [$size, $count, $global]) {
    try {
        $ch->qos($size, $count, $global);
    } catch (AMQP\Exceptions\Exception $e) {
        echo get_class($e), ": ", $e->getMessage(), "\n";
    }
}

var_dump($ch->getPrefetchSize(), $ch->getPrefetchCount(), $ch->getGlobalPrefetchSize(), $ch->getGlobalPrefetchCount());
?>
==DONE==
--EXPECT--
AMQP\Exceptions\ConnectionException: Parameter 'prefetchSize' must be between 0 and 4294967295.
AMQP\Exceptions\ConnectionException: Parameter 'prefetchCount' must be between 0 and 65535.
AMQP\Exceptions\ConnectionException: Parameter 'prefetchCount' must be between 0 and 65535.
int(0)
int(10)
int(0)
int(0)
==DONE==
