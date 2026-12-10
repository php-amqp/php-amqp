--TEST--
AMQPChannel::waitForConfirm() and AMQPQueue::consume() - frames for other channels and unexpected methods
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

function connection(): AMQPConnection
{
    $cnn = new AMQPConnection();
    $cnn->setHost(getenv('PHP_AMQP_HOST'));
    $cnn->setReadTimeout(2);
    $cnn->connect();

    return $cnn;
}

// A basic.return for another channel without a return callback does not stop waiting
$cnn = connection();
$ch1 = new AMQPChannel($cnn);
$ch1->confirmSelect();
$ch2 = new AMQPChannel($cnn);
(new AMQPExchange($ch2))->publish('message', 'no-such-queue-' . bin2hex(random_bytes(8)), AMQP_MANDATORY);
try {
    $ch1->waitForConfirm(1);
} catch (AMQPException $e) {
    echo get_class($e), ': ', $e->getMessage(), PHP_EOL;
}
var_dump($cnn->isConnected());

// A delivery for another channel can not be handled while waiting for confirms
$q = new AMQPQueue($ch2);
$q->setFlags(AMQP_EXCLUSIVE);
$q->declareQueue();
$q->consume();
(new AMQPExchange($ch2))->publish('message', $q->getName());
try {
    $ch1->waitForConfirm(1);
} catch (AMQPException $e) {
    echo get_class($e), ': ', $e->getMessage(), PHP_EOL;
}
var_dump($cnn->isConnected());

// The broker cancels the consumer when its queue is deleted, consuming then runs into the read timeout
$cnn = connection();
$ch = new AMQPChannel($cnn);
$q = new AMQPQueue($ch);
$q->setName('queue-' . bin2hex(random_bytes(8)));
$q->setFlags(AMQP_AUTODELETE);
$q->declareQueue();
(new AMQPExchange($ch))->publish('message', $q->getName());
try {
    $q->consume(function (AMQPEnvelope $envelope, AMQPQueue $queue) use ($cnn) {
        echo 'Received ', $envelope->getBody(), PHP_EOL;
        $queue->ack($envelope->getDeliveryTag());
        $other = new AMQPQueue(new AMQPChannel($cnn));
        $other->setName($queue->getName());
        $other->delete();
    });
} catch (AMQPException $e) {
    echo get_class($e), ': ', trim($e->getMessage()), PHP_EOL;
}
?>
--EXPECT--
Unhandled basic.return method from server received. Use AMQP\Channel::setReturnCallback() to process it.
AMQP\Exceptions\QueueException: Wait timeout exceed
bool(true)
AMQP\Exceptions\Exception: unexpected method received
bool(false)
Received message
AMQP\Exceptions\QueueException: Consumer timeout exceed
