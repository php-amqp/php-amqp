--TEST--
Consume immediately propagates exceptions from the confirm handler
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (!getenv("PHP_AMQP_HOST")) print "skip PHP_AMQP_HOST environment variable is not set";
?>
--INI--
auto_prepend_file={PWD}/_legacy_connection.php.inc
--FILE--
<?php
$cnn = new AMQPConnection(['host' => getenv('PHP_AMQP_HOST')]);
$cnn->connect();
$ch = new AMQP\Channel($cnn);
$q = new AMQP\Queue($ch);
$q->setFlags(AMQP\Flags\Exclusive::Flag | AMQP\Flags\AutoDelete::Flag);
$q->declareQueue();
$ex = new AMQP\Exchange($ch);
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
