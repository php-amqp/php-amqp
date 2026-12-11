--TEST--
AMQPConnection default CA getter, setters and constructor parameter
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
?>
--INI--
amqp.deprecate_aliases=0
error_reporting=E_ALL & ~E_DEPRECATED
--FILE--
<?php
$cnn = new AMQPConnection();
var_dump($cnn->isDefaultCaEnabled());
$cnn->enableDefaultCa();
var_dump($cnn->isDefaultCaEnabled());
$cnn->disableDefaultCa();
var_dump($cnn->isDefaultCaEnabled());

$cnn = new AMQPConnection(['default_ca' => true]);
var_dump($cnn->isDefaultCaEnabled());

$cnn = new AMQPConnection(['default_ca' => false]);
var_dump($cnn->isDefaultCaEnabled());
?>
--EXPECT--
bool(false)
bool(true)
bool(false)
bool(true)
bool(false)
