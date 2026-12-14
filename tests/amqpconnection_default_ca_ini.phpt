--TEST--
AMQPConnection default CA from INI setting
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
?>
--INI--
auto_prepend_file={PWD}/_legacy_connection.php.inc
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
