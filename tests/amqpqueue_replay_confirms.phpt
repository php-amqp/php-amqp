--TEST--
consume() delivers deferred confirms before reading newer ones
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (!getenv("PHP_AMQP_HOST")) print "skip PHP_AMQP_HOST environment variable is not set";
?>
--FILE--
<?php
$c = (new AMQP\ConnectionPool())->connect(AMQP\ConnectionInfo::create(['host' => getenv('PHP_AMQP_HOST'), 'readTimeout' => 3]));
$ch = new AMQP\Channel($c);
$q = new AMQP\Queue($ch);
$q->setFlags(AMQP\Flags\Exclusive::Flag);
$q->declareQueue();
$x = new AMQP\Exchange($ch);
$other = new AMQP\Channel($c);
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
} catch (AMQP\Exceptions\QueueException $e) {
    echo $e->getMessage(), PHP_EOL;
}
$x->publish('second', $q->getName());
$read = [$c->io()->getStream()];
if (!$c->io()->hasBufferedInput() && !stream_select($read, $write, $except, 3)) {
    exit('No second confirm arrived');
}
$q->consume(function () { echo "delivery\n"; return false; }, AMQP\Flags\AutoAck::Flag);
?>
--EXPECT--
Wait timeout exceed
ack 1
ack 2
delivery
