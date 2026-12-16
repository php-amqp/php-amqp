--TEST--
A closed channel’s queued confirms cannot acknowledge a new publish on its ID
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (!getenv("PHP_AMQP_HOST")) print "skip PHP_AMQP_HOST environment variable is not set";
?>
--FILE--
<?php
$c = new AMQPConnection(['host' => getenv('PHP_AMQP_HOST'), 'read_timeout' => 3, 'channel_max' => 1]);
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
$ch->close();
$new = new AMQPChannel($c);
$new->confirmSelect();
$reject = new AMQPQueue($new);
$reject->setFlags(AMQP_EXCLUSIVE);
$reject->setArguments(['x-max-length' => 0, 'x-overflow' => 'reject-publish']);
$reject->declareQueue();
$new->setConfirmCallback(
    function ($tag) { echo "unexpected ack $tag\n"; return true; },
    function ($tag) { echo "nack $tag\n"; return false; }
);
(new AMQPExchange($new))->publish('rejected', $reject->getName());
$new->waitForConfirm(3);
?>
--EXPECT--
nack 1
