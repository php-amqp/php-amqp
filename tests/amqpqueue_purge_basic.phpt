--TEST--
AMQPQueue::purge returns the number of messages removed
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
$ex->publish('one', $q->getName());
$ex->publish('two', $q->getName());
var_dump($q->purge(), $q->purge());
?>
--EXPECT--
int(2)
int(0)
