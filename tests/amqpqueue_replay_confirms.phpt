--TEST--
consume() delivers deferred confirms before reading newer ones
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (!getenv("PHP_AMQP_HOST")) print "skip PHP_AMQP_HOST environment variable is not set";
?>
--FILE--
<?php
$c = new AMQPConnection(['host' => getenv('PHP_AMQP_HOST'), 'read_timeout' => 3]);
$c->connect();
$ch = new AMQPChannel($c);
$q = new AMQPQueue($ch);
$q->setFlags(AMQP_EXCLUSIVE);
$q->declareQueue();
$x = new AMQPExchange($ch);
$other = new AMQPChannel($c);
$ch->confirmSelect();
$ch->setConfirmCallback(function ($tag) {
    echo "ack $tag\n";
    return false;
});
$x->publish('first', $q->getName());
$read = [$c->io()->getStream()];
$write = $except = null;
if (!$c->io()->hasBufferedInput() && !stream_select($read, $write, $except, 3)) {
    exit('No confirm arrived');
}
try {
    $other->waitForConfirm(0.1);
} catch (AMQPQueueException $e) {
    echo $e->getMessage(), PHP_EOL;
}
$x->publish('second', $q->getName());
$read = [$c->io()->getStream()];
if (!$c->io()->hasBufferedInput() && !stream_select($read, $write, $except, 3)) {
    exit('No second confirm arrived');
}
$q->consume(function () { echo "delivery\n"; return false; }, AMQP_AUTOACK);
?>
--EXPECT--
Wait timeout exceed
ack 1
ack 2
delivery
