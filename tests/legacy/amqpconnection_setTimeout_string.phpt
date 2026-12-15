--TEST--
AMQPConnection setTimeout string
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
?>
--INI--
auto_prepend_file={PWD}/../_legacy_connection.php.inc
--FILE--
<?php
$cnn = new AMQPConnection();
$cnn->setTimeout(".34");
var_dump($cnn->getTimeout());
$cnn->setTimeout("4.7e-2");
var_dump($cnn->getTimeout());?>
--EXPECTF--
Deprecated: Method AMQPConnection::setTimeout() is deprecated%S in %s on line 3

Deprecated: Method AMQPConnection::getTimeout() is deprecated%S in %s on line 4
float(0.34)

Deprecated: Method AMQPConnection::setTimeout() is deprecated%S in %s on line 5

Deprecated: Method AMQPConnection::getTimeout() is deprecated%S in %s on line 6
float(0.047)
