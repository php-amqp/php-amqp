--TEST--
AMQPConnection default CA from INI setting
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
?>
--INI--
amqp.deprecate_aliases=0
error_reporting=E_ALL & ~E_DEPRECATED
amqp.default_ca=1
--FILE--
<?php
$cnn = new AMQPConnection();
var_dump($cnn->isDefaultCaEnabled());

$cnn = new AMQPConnection(['default_ca' => false]);
var_dump($cnn->isDefaultCaEnabled());
?>
--EXPECT--
bool(true)
bool(false)
