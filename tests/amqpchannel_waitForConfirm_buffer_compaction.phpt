--TEST--
AMQPChannel::waitForConfirm() - confirms kept for another channel stay in order when replayed in parts
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (!getenv("PHP_AMQP_HOST")) print "skip PHP_AMQP_HOST environment variable is not set";
?>
--FILE--
<?php
$cnn = new AMQPConnection();
$cnn->setHost(getenv('PHP_AMQP_HOST'));
$cnn->connect();

$ch1 = new AMQPChannel($cnn);
$ch1->confirmSelect();

$ch2 = new AMQPChannel($cnn);
$ch2->confirmSelect();
$q = new AMQPQueue($ch2);
$q->setFlags(AMQP_EXCLUSIVE);
$q->declareQueue();
$ex = new AMQPExchange($ch2);

// Each confirm for channel 2 is read separately while waiting on channel 1, which has nothing to confirm
function publishAndKeep(AMQPExchange $ex, AMQPQueue $q, AMQPChannel $ch1): void
{
    $ex->publish('message', $q->getName());
    try {
        $ch1->waitForConfirm(0.5);
    } catch (AMQPQueueException $e) {
    }
}

publishAndKeep($ex, $q, $ch1);
publishAndKeep($ex, $q, $ch1);
publishAndKeep($ex, $q, $ch1);

$ch2->setConfirmCallback(function (int $deliveryTag) {
    echo 'First replay: ', $deliveryTag, PHP_EOL;
    return false;
});
$ch2->waitForConfirm(1);

// Keeping another confirm while the first one was already replayed
publishAndKeep($ex, $q, $ch1);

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
