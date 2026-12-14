--TEST--
AMQPQueue::cancel() - the broker closed the channel before answering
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
$q->consume(null, AMQP\Flags\None::Flag, 'consumer');

// Rejecting an unknown delivery tag gets no answer, the broker closes the channel instead
$q->reject(42);
try {
    $q->cancel('consumer');
} catch (AMQP\Exceptions\Exception $e) {
    echo get_class($e), '(', $e->getCode(), '): ', $e->getMessage(), PHP_EOL;
}
var_dump($ch->isConnected(), $cnn->isConnected());
?>
--EXPECT--
AMQP\Exceptions\QueueException(406): Server channel error: 406, message: PRECONDITION_FAILED - unknown delivery tag 42
bool(false)
bool(true)
