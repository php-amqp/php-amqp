--TEST--
AMQPConnection setTimeout deprecated
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
?>
--INI--
amqp.deprecate_aliases=0
--FILE--
<?php
$cnn = new AMQPConnection();
$cnn->setTimeout(0);
$cnn->getTimeout();
?>
--EXPECTF--
Deprecated: Method AMQPConnection::setTimeout() is deprecated%S in %s on line 3

Deprecated: Method AMQPConnection::getTimeout() is deprecated%S in %s on line 4
