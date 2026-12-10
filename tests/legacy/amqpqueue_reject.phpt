--TEST--
AMQPQueue::reject() - with and without requeue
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
$cnn->connect();

$ch = new AMQPChannel($cnn);

$q = new AMQPQueue($ch);
$q->setFlags(AMQP_EXCLUSIVE);
$q->declareQueue();

$ex = new AMQPExchange($ch);
$ex->publish('message', $q->getName());

$env = $q->get();
echo $env->getBody(), ' redelivered: ', var_export($env->isRedelivery(), true), PHP_EOL;
$q->reject($env->getDeliveryTag(), AMQP_REQUEUE);

$env = $q->get();
echo $env->getBody(), ' redelivered: ', var_export($env->isRedelivery(), true), PHP_EOL;
$q->reject($env->getDeliveryTag());

var_dump($q->get());

// An unknown delivery tag closes the channel
$q->reject(42);
try {
    $q->get();
} catch (AMQPException $e) {
    echo get_class($e), '(', $e->getCode(), '): ', $e->getMessage(), PHP_EOL;
}

try {
    $q->reject(1);
} catch (AMQPException $e) {
    echo get_class($e), ': ', $e->getMessage(), PHP_EOL;
}
?>
--EXPECT--
message redelivered: false
message redelivered: true
NULL
AMQP\Exceptions\QueueException(406): Server channel error: 406, message: PRECONDITION_FAILED - unknown delivery tag 42
AMQP\Exceptions\ChannelException: Could not reject message. No channel available.
