--TEST--
Calling AMQPChannel::__construct() twice releases the previously opened channel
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

$ch = new AMQPChannel($cnn);
$ch->__construct($cnn);
var_dump($cnn->getUsedChannels());
var_dump($ch->isConnected());

unset($ch);
var_dump($cnn->getUsedChannels());
?>
==DONE==
--EXPECT--
int(1)
bool(true)
int(0)
==DONE==
