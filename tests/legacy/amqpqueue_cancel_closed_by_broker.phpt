--TEST--
AMQPQueue::cancel() - the broker closed the channel before answering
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
$q->consume(null, AMQP_NOPARAM, 'consumer');

// Rejecting an unknown delivery tag gets no answer, the broker closes the channel instead
$q->reject(42);
try {
    $q->cancel('consumer');
} catch (AMQPException $e) {
    echo get_class($e), '(', $e->getCode(), '): ', $e->getMessage(), PHP_EOL;
}
var_dump($ch->isConnected(), $cnn->isConnected());
?>
--EXPECT--
AMQP\Exceptions\QueueException(406): Server channel error: 406, message: PRECONDITION_FAILED - unknown delivery tag 42
bool(false)
bool(true)
