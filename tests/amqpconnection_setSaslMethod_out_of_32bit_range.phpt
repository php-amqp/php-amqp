--TEST--
AMQPConnection::setSaslMethod() rejects values that only match a valid method in their lower 32 bits
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (PHP_INT_SIZE < 8) print "skip 64-bit only";
?>
--INI--
auto_prepend_file={PWD}/_legacy_connection.php.inc
--FILE--
<?php
$cnn = new AMQPConnection();
try {
    $cnn->setSaslMethod((1 << 32) + AMQP\SaslMethod::Plain->value);
} catch (AMQP\Exceptions\ConnectionException $e) {
    echo get_class($e), ": ", $e->getMessage(), "\n";
}
var_dump($cnn->getSaslMethod() === AMQP\SaslMethod::Plain->value);
?>
==DONE==
--EXPECT--
AMQP\Exceptions\ConnectionException: Invalid SASL method given. Method must be AMQP_SASL_METHOD_PLAIN or AMQP_SASL_METHOD_EXTERNAL.
bool(true)
==DONE==
