--TEST--
AMQPQueue::consume() - basic.nack for the consuming channel and for other channels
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
$cnn = new AMQPConnection();
$cnn->setHost(getenv('PHP_AMQP_HOST'));
$cnn->setReadTimeout(2);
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

$consumeChannel = new AMQPChannel($cnn);
$consumeChannel->confirmSelect();
$consumeChannel->setConfirmCallback(function () {
    return true;
}, function (int $deliveryTag) {
    echo 'Nacked on the consuming channel: ', $deliveryTag, PHP_EOL;
    return true;
});
$rejecting = rejectingQueue($consumeChannel);
$queue = new AMQPQueue($consumeChannel);
$queue->setFlags(AMQP_EXCLUSIVE);
$queue->declareQueue();
$consumeExchange = new AMQPExchange($consumeChannel);

$otherChannel = new AMQPChannel($cnn);
$otherChannel->confirmSelect();
$otherChannel->setConfirmCallback(null, function (int $deliveryTag) {
    echo 'Nacked on the other channel: ', $deliveryTag, PHP_EOL;
    return false;
});
$otherRejecting = rejectingQueue($otherChannel);
$otherExchange = new AMQPExchange($otherChannel);

$consumeExchange->publish('job', $queue->getName());

try {
    $queue->consume(function (AMQPEnvelope $envelope, AMQPQueue $queue) use ($consumeExchange, $rejecting, $otherExchange, $otherRejecting) {
        echo 'Received ', $envelope->getBody(), PHP_EOL;
        $queue->ack($envelope->getDeliveryTag());
        $otherExchange->publish('rejected', $otherRejecting->getName());
        $consumeExchange->publish('rejected', $rejecting->getName());
    });
} catch (AMQPQueueException $e) {
    echo $e->getMessage(), PHP_EOL;
}

echo 'Waiting on the other channel', PHP_EOL;
$otherChannel->waitForConfirm(1);
?>
--EXPECT--
Received job
Nacked on the consuming channel: 2
Consumer timeout exceed
Waiting on the other channel
Nacked on the other channel: 1
