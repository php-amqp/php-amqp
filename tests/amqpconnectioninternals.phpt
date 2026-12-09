--TEST--
AMQPConnectionInternals is only created by AMQPConnection::expose() and follows the connection
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (!getenv("PHP_AMQP_HOST")) print "skip PHP_AMQP_HOST environment variable is not set";
?>
--FILE--
<?php
$rc = new ReflectionClass(AMQPConnectionInternals::class);
var_dump($rc->isFinal(), $rc->getConstructor()->isPrivate());

try {
    new AMQPConnectionInternals();
} catch (Error $e) {
    echo get_class($e), "\n";
}

try {
    serialize((new AMQPConnection())->expose());
} catch (Exception $e) {
    echo get_class($e), "\n";
}

$cnn = new AMQPConnection();
$cnn->setHost(getenv('PHP_AMQP_HOST'));
$internals = $cnn->expose();
var_dump($internals->getSocket());

$cnn->connect();
var_dump(is_resource($internals->getSocket()));

$cnn->disconnect();
var_dump($internals->getSocket());

$cnn->reconnect();
var_dump(is_resource($internals->getSocket()));

// The internals keep the connection alive
$internals = (function () {
    $cnn = new AMQPConnection();
    $cnn->setHost(getenv('PHP_AMQP_HOST'));
    $cnn->connect();
    return $cnn->expose();
})();
var_dump(is_resource($internals->getSocket()));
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
