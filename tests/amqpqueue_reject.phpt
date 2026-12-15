--TEST--
AMQPQueue::reject() - with and without requeue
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

$ch = new AMQP\Channel($cnn);

$q = new AMQP\Queue($ch);
$q->setFlags(AMQP\Flags\Exclusive::Flag);
$q->declareQueue();

$ex = new AMQP\Exchange($ch);
$ex->publish('message', $q->getName());

$env = $q->get();
echo $env->getBody(), ' redelivered: ', var_export($env->isRedelivery(), true), PHP_EOL;
$q->reject($env->getDeliveryTag(), AMQP\Flags\Requeue::Flag);

$env = $q->get();
echo $env->getBody(), ' redelivered: ', var_export($env->isRedelivery(), true), PHP_EOL;
$q->reject($env->getDeliveryTag());

var_dump($q->get());

// An unknown delivery tag closes the channel
$q->reject(42);
try {
    $q->get();
} catch (AMQP\Exceptions\Exception $e) {
    echo get_class($e), '(', $e->getCode(), '): ', $e->getMessage(), PHP_EOL;
}

try {
    $q->reject(1);
} catch (AMQP\Exceptions\Exception $e) {
    echo get_class($e), ': ', $e->getMessage(), PHP_EOL;
}
?>
--EXPECT--
message redelivered: false
message redelivered: true
NULL
AMQP\Exceptions\QueueException(406): Server channel error: 406, message: PRECONDITION_FAILED - unknown delivery tag 42
AMQP\Exceptions\ChannelException: Could not reject message. No channel available.
