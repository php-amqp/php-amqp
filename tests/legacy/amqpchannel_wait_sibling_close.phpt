--TEST--
A channel wait handles a broker close on its originating channel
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
$cnn = new AMQPConnection(['host' => getenv('PHP_AMQP_HOST')]);
$cnn->connect();
$ch = new AMQPChannel($cnn);
$sibling = new AMQPChannel($cnn);
$ex = new AMQPExchange($sibling);
$ex->setName('missing.' . bin2hex(random_bytes(16)));
$ex->publish('body');
try { $ch->waitForConfirm(2); } catch (AMQPException $e) { echo $e->getCode(), PHP_EOL; }
var_dump($sibling->isConnected(), $ch->isConnected());
$ch->qos(0, 3);
?>
--EXPECT--
404
bool(false)
bool(true)
