--TEST--
AMQPQueue::purge returns the number of messages removed
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (!getenv("PHP_AMQP_HOST")) print "skip PHP_AMQP_HOST environment variable is not set";
?>
--FILE--
<?php
$cnn = new AMQPConnection(['host' => getenv('PHP_AMQP_HOST')]);
$cnn->connect();
$ch = new AMQP\Channel($cnn);
$q = new AMQP\Queue($ch);
$q->setFlags(AMQP\QueueFlags::EXCLUSIVE | AMQP\QueueFlags::AUTODELETE);
$q->declareQueue();
$ex = new AMQP\Exchange($ch);
$ex->publish('one', $q->getName());
$ex->publish('two', $q->getName());
var_dump($q->purge(), $q->purge());
?>
--EXPECT--
int(2)
int(0)
