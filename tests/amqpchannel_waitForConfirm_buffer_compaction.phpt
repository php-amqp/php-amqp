--TEST--
AMQPChannel::waitForConfirm() - confirms kept for another channel stay in order when replayed in parts
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (!getenv("PHP_AMQP_HOST")) print "skip PHP_AMQP_HOST environment variable is not set";
?>
--INI--
auto_prepend_file={PWD}/_legacy_connection.php.inc
--FILE--
<?php
// Without heartbeats, the only frames that can arrive are the confirms waited for below
$cnn = new AMQPConnection(['heartbeat' => 0]);
$cnn->setHost(getenv('PHP_AMQP_HOST'));
$cnn->connect();

$ch1 = new AMQP\Channel($cnn);
$ch1->confirmSelect();

$ch2 = new AMQP\Channel($cnn);
$ch2->confirmSelect();
$q = new AMQP\Queue($ch2);
$q->setFlags(AMQP\Flags\Exclusive::Flag);
$q->declareQueue();
$ex = new AMQP\Exchange($ch2);

// Each confirm for channel 2 arrives before the next publish, so the broker can not combine them into one. Waiting on
// channel 1, which has nothing to confirm, reads it and keeps it for channel 2.
function publishAndKeep(AMQPConnection $cnn, AMQP\Exchange $ex, AMQP\Queue $q, AMQP\Channel $ch1): void
{
    $ex->publish('message', $q->getName());

    $read = [$cnn->io()->getStream()];
    $write = $except = null;
    if (!$cnn->io()->hasBufferedInput() && stream_select($read, $write, $except, 5) !== 1) {
        echo 'No confirm arrived', PHP_EOL;
    }

    try {
        $ch1->waitForConfirm(0.1);
    } catch (AMQP\Exceptions\QueueException $e) {
    }
}

publishAndKeep($cnn, $ex, $q, $ch1);
publishAndKeep($cnn, $ex, $q, $ch1);
publishAndKeep($cnn, $ex, $q, $ch1);

$ch2->setConfirmCallback(function (int $deliveryTag) {
    echo 'First replay: ', $deliveryTag, PHP_EOL;
    return false;
});
$ch2->waitForConfirm(1);

// Keeping another confirm while the first one was already replayed
publishAndKeep($cnn, $ex, $q, $ch1);

$ch2->setConfirmCallback(function (int $deliveryTag) {
    echo 'Second replay: ', $deliveryTag, PHP_EOL;
    return $deliveryTag < 4;
});
$ch2->waitForConfirm(1);
?>
--EXPECT--
First replay: 1
Second replay: 2
Second replay: 3
Second replay: 4
