--TEST--
AMQPConnectionIO is only created by AMQPConnection::io() and follows the connection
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
$rc = new ReflectionClass(AMQPConnectionIO::class);
var_dump($rc->isFinal(), $rc->getConstructor()->isPrivate());

try {
    new AMQPConnectionIO();
} catch (Error $e) {
    echo get_class($e), "\n";
}

try {
    serialize((new AMQPConnection())->io());
} catch (Exception $e) {
    echo get_class($e), "\n";
}

$cnn = new AMQPConnection();
$cnn->setHost(getenv('PHP_AMQP_HOST'));
$io = $cnn->io();
var_dump($io->getStream());

$cnn->connect();
var_dump(is_resource($io->getStream()));

$cnn->disconnect();
var_dump($io->getStream());

$cnn->reconnect();
var_dump(is_resource($io->getStream()));

// The I/O object keeps the connection alive
$io = (function () {
    $cnn = new AMQPConnection();
    $cnn->setHost(getenv('PHP_AMQP_HOST'));
    $cnn->connect();
    return $cnn->io();
})();
var_dump(is_resource($io->getStream()));
?>
==DONE==
--EXPECT--
bool(true)
bool(true)
Error
Exception
NULL
bool(true)
NULL
bool(true)
bool(true)
==DONE==
