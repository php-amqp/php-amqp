--TEST--
AMQPChannel::waitForConfirm() - basic.nack from the broker, on the waiting channel and on another channel
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (!getenv("PHP_AMQP_HOST")) print "skip PHP_AMQP_HOST environment variable is not set";
?>
--INI--
amqp.deprecate_aliases=0
error_reporting=E_ALL & ~E_DEPRECATED
--FILE--
<?php
set_error_handler(function ($errno, $errstr) {
    echo $errstr, PHP_EOL;
}, E_ALL & ~E_DEPRECATED);

$cnn = new AMQPConnection();
$cnn->setHost(getenv('PHP_AMQP_HOST'));
$cnn->connect();

// A full queue that rejects new messages makes the broker nack every publish
function rejectingQueue(AMQPChannel $ch): AMQPQueue
{
    $q = new AMQPQueue($ch);
    $q->setFlags(AMQP_EXCLUSIVE);
    $q->setArguments(['x-max-length' => 0, 'x-overflow' => 'reject-publish']);
    $q->declareQueue();

    return $q;
}

$ch1 = new AMQPChannel($cnn);
$ch1->confirmSelect();
$q1 = rejectingQueue($ch1);
$ex1 = new AMQPExchange($ch1);

// Without a nack callback
$ex1->publish('message', $q1->getName());
$ch1->waitForConfirm(5);

$ch1->setConfirmCallback(
    function () {
        echo 'Unexpected ack', PHP_EOL;
        return false;
    },
    function (int $deliveryTag, bool $multiple, bool $requeue) {
        echo 'Nacked on channel 1: ', $deliveryTag, PHP_EOL;
        return false;
    }
);
$ex1->publish('message', $q1->getName());
$ch1->waitForConfirm(5);

$ch2 = new AMQPChannel($cnn);
$ch2->confirmSelect();
$q2 = rejectingQueue($ch2);
$ex2 = new AMQPExchange($ch2);
$ch2->setConfirmCallback(
    function () {
        echo 'Unexpected ack', PHP_EOL;
        return false;
    },
    function (int $deliveryTag) {
        echo 'Nacked on channel 2: ', $deliveryTag, PHP_EOL;
        return false;
    }
);

// The nack for channel 2 arrives while waiting on channel 1 and is kept for channel 2
$ex2->publish('message', $q2->getName());
try {
    $ch1->waitForConfirm(1);
} catch (AMQPException $e) {
    echo get_class($e), ': ', $e->getMessage(), PHP_EOL;
}
echo 'Waiting on channel 2', PHP_EOL;
$ch2->waitForConfirm(1);
?>
--EXPECT--
Unhandled basic.nack method from server received. Use AMQP\Channel::setConfirmCallback() to process it.
Nacked on channel 1: 2
AMQP\Exceptions\QueueException: Wait timeout exceed
Waiting on channel 2
Nacked on channel 2: 1
