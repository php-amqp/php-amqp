--TEST--
AMQPConnection setTimeout deprecated
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
?>
--INI--
auto_prepend_file={PWD}/_legacy_connection.php.inc
--FILE--
<?php
foreach (['set', 'get'] as $prefix) {
    $method = new ReflectionMethod(AMQPConnection::class, $prefix . 'Timeout');
    var_dump($method->isDeprecated());
    $attribute = $method->getAttributes(Deprecated::class)[0];
    echo $attribute->getArguments()['message'], PHP_EOL;
}

$cnn = new AMQPConnection();
$cnn->setTimeout(0);
$cnn->getTimeout();
?>
--EXPECTF--
bool(true)
use AMQPConnection::setReadTimeout($timeout) instead
bool(true)
use AMQPConnection::getReadTimeout() instead

Deprecated: Method AMQPConnection::setTimeout() is deprecated%S in %s on line 10

Deprecated: Method AMQPConnection::getTimeout() is deprecated%S in %s on line 11
