--TEST--
AMQPConnection::setSaslMethod() rejects values that only match a valid method in their lower 32 bits
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (PHP_INT_SIZE < 8) print "skip 64-bit only";
?>
--INI--
amqp.deprecate_aliases=0
error_reporting=E_ALL & ~E_DEPRECATED
--FILE--
<?php
$cnn = new AMQPConnection();
try {
    $cnn->setSaslMethod((1 << 32) + AMQP_SASL_METHOD_PLAIN);
} catch (AMQPConnectionException $e) {
    echo get_class($e), ": ", $e->getMessage(), "\n";
}
var_dump($cnn->getSaslMethod() === AMQP_SASL_METHOD_PLAIN);
?>
==DONE==
--EXPECT--
AMQP\Exceptions\ConnectionException: Invalid SASL method given. Method must be AMQP_SASL_METHOD_PLAIN or AMQP_SASL_METHOD_EXTERNAL.
bool(true)
==DONE==
