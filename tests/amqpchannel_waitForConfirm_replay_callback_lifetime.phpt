--TEST--
AMQP\Channel::waitForConfirm() - a callback replaying confirms read on another channel may close or replace its channel
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (!getenv("PHP_AMQP_HOST")) print "skip PHP_AMQP_HOST environment variable is not set";
?>
--INI--
auto_prepend_file={PWD}/_legacy_connection.php.inc
--FILE--
<?php
$cnn = new AMQPConnection();
$cnn->setHost(getenv('PHP_AMQP_HOST'));
$cnn->connect();

$waiter = new AMQP\Channel($cnn);
$waiter->confirmSelect();
$waiter->setConfirmCallback(fn () => true, fn () => false);
$waiterExchange = new AMQP\Exchange($waiter);

function confirming_channel(AMQPConnection $cnn): array {
    $ch = new AMQP\Channel($cnn);
    $ch->confirmSelect();
    return [$ch, new AMQP\Exchange($ch)];
}

// Read the owner's confirms while waiting on another channel, so the owner replays them from its queue
function queue_confirms(AMQP\Channel $waiter, AMQP\Exchange $waiterExchange, AMQP\Exchange $ex) {
    $ex->publish('message 1', 'routing.key');
    $ex->publish('message 2', 'routing.key');
    $waiterExchange->publish('message', 'routing.key');
    try {
        $waiter->waitForConfirm(1);
    } catch (AMQP\Exceptions\QueueException $e) {
    }
}

function wait_on(AMQP\Channel $ch) {
    try {
        $ch->waitForConfirm(1);
    } catch (AMQP\Exceptions\Exception $e) {
        echo get_class($e), ": ", $e->getMessage(), "\n";
    }
}

echo "channel closed in a replayed ack callback\n";
[$ch, $ex] = confirming_channel($cnn);
$ch->setConfirmCallback(function (int $tag) use ($ch) {
    echo "ack $tag\n";
    $ch->close();
});
queue_confirms($waiter, $waiterExchange, $ex);
wait_on($ch);

echo "channel replaced in a replayed ack callback\n";
[$ch, $ex] = confirming_channel($cnn);
$ch->setConfirmCallback(function (int $tag) use ($ch, $cnn) {
    echo "ack $tag\n";
    $ch->__construct($cnn);
});
queue_confirms($waiter, $waiterExchange, $ex);
wait_on($ch);
var_dump($ch->isConnected());

echo "replayed acks for a live channel are still delivered\n";
[$ch, $ex] = confirming_channel($cnn);
$ch->setConfirmCallback(function (int $tag) {
    echo "ack $tag\n";
    return $tag < 2;
});
queue_confirms($waiter, $waiterExchange, $ex);
wait_on($ch);

var_dump($cnn->isConnected(), $waiter->isConnected());
?>
==DONE==
--EXPECT--
channel closed in a replayed ack callback
ack 1
AMQP\Exceptions\ChannelException: Could not wait for confirm methods. No channel available.
channel replaced in a replayed ack callback
ack 1
AMQP\Exceptions\ChannelException: Channel changed during the callback.
bool(true)
replayed acks for a live channel are still delivered
ack 1
ack 2
bool(true)
bool(true)
==DONE==
