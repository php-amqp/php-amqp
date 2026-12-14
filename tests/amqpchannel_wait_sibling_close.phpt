--TEST--
A channel wait handles a broker close on its originating channel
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
$sibling = new AMQP\Channel($cnn);
$ex = new AMQP\Exchange($sibling);
$ex->setName('missing.' . bin2hex(random_bytes(16)));
$ex->publish('body');
try { $ch->waitForConfirm(2); } catch (AMQP\Exceptions\Exception $e) { echo $e->getCode(), PHP_EOL; }
var_dump($sibling->isConnected(), $ch->isConnected());
$ch->qos(0, 3);
?>
--EXPECT--
404
bool(false)
bool(true)
