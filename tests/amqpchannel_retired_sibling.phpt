--TEST--
A closed channel’s queued confirms do not interfere with a sibling
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (!getenv("PHP_AMQP_HOST")) print "skip PHP_AMQP_HOST environment variable is not set";
?>
--FILE--
<?php
$c = new AMQPConnection(['host' => getenv('PHP_AMQP_HOST'), 'read_timeout' => 3, 'channel_max' => 3]);
$c->connect();
$ch = new AMQPChannel($c);
$q = new AMQPQueue($ch);
$q->setFlags(AMQP_EXCLUSIVE);
$q->declareQueue();
$x = new AMQPExchange($ch);
$ch->confirmSelect();
$x->publish('old', $q->getName());
$read = [$c->io()->getStream()];
$write = $except = null;
if (!$c->io()->hasBufferedInput() && !stream_select($read, $write, $except, 3)) {
    exit('No confirm arrived');
}
$ch->qos(0, 4); // This RPC queues the old ack in librabbitmq.
$sibling = new AMQPChannel($c);
$sibling->confirmSelect();
$sibling->setConfirmCallback(function ($tag) { echo "sibling ack $tag\n"; return false; });
(new AMQPExchange($sibling))->publish('second', $q->getName());
$ch->close();
$new = new AMQPChannel($c);
var_dump($new->getChannelId() !== $ch->getChannelId());
$sibling->waitForConfirm(3);
$new->close();
$again = new AMQPChannel($c);
var_dump($again->isConnected());
?>
--EXPECT--
bool(true)
sibling ack 1
bool(true)
