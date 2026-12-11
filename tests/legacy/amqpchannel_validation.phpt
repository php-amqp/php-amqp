--TEST--
AMQPChannel parameter validation
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (!getenv("PHP_AMQP_HOST")) print "skip PHP_AMQP_HOST environment variable is not set";
?>
--INI--
amqp.deprecate_aliases=0
error_reporting=E_ALL & ~E_DEPRECATED
--FILE--
<?php


$cnn = new AMQPConnection();
$cnn->setHost(getenv('PHP_AMQP_HOST'));
$cnn->connect();

$chan = new AMQPChannel($cnn);
try {
    $chan->setPrefetchSize(-1);
} catch (\Throwable $t) {
    printf("%s: %s\n", get_class($t), $t->getMessage());
}
try {
    $chan->setGlobalPrefetchSize(-1);
} catch (\Throwable $t) {
    printf("%s: %s\n", get_class($t), $t->getMessage());
}
try {
    $chan->setPrefetchCount(-1);
} catch (\Throwable $t) {
    printf("%s: %s\n", get_class($t), $t->getMessage());
}
try {
    $chan->setPrefetchCount(PHP_INT_MAX);
} catch (\Throwable $t) {
    printf("%s: %s\n", get_class($t), $t->getMessage());
}
try {
    $chan->setGlobalPrefetchCount(-1);
} catch (\Throwable $t) {
    printf("%s: %s\n", get_class($t), $t->getMessage());
}
try {
    $chan->setGlobalPrefetchCount(PHP_INT_MAX);
} catch (\Throwable $t) {
    printf("%s: %s\n", get_class($t), $t->getMessage());
}
?>
==DONE==
--EXPECTF--
AMQP\Exceptions\ConnectionException: Parameter 'prefetchSize' must be between 0 and 4294967295.
AMQP\Exceptions\ConnectionException: Parameter 'globalPrefetchSize' must be between 0 and 4294967295.
AMQP\Exceptions\ConnectionException: Parameter 'prefetchCount' must be between 0 and 65535.
AMQP\Exceptions\ConnectionException: Parameter 'prefetchCount' must be between 0 and 65535.
AMQP\Exceptions\ConnectionException: Parameter 'globalPrefetchCount' must be between 0 and 65535.
AMQP\Exceptions\ConnectionException: Parameter 'globalPrefetchCount' must be between 0 and 65535.
==DONE==