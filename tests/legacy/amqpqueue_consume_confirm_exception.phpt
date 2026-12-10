--TEST--
Consume immediately propagates exceptions from the confirm handler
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
$q = new AMQPQueue($ch);
$q->setFlags(AMQP_EXCLUSIVE | AMQP_AUTODELETE);
$q->declareQueue();
$ex = new AMQPExchange($ch);
$cnn->setReadTimeout(1.0);
$ch->confirmSelect();
$ch->setConfirmCallback(function () { throw new LogicException('confirm callback'); });
$ex->publish('body', 'unroutable.' . bin2hex(random_bytes(16)));
try { $q->consume(function () {}); } catch (LogicException $e) { echo $e->getMessage(), PHP_EOL; }
var_dump($ch->isConnected());
?>
--EXPECT--
confirm callback
bool(true)
