--TEST--
AMQPChannel::commitTransaction() and AMQPChannel::rollbackTransaction()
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

$ch->startTransaction();
$ex->publish('rolled back', $q->getName());
$ch->rollbackTransaction();
var_dump($q->get());

$ex->publish('committed', $q->getName());
$ch->commitTransaction();
echo $q->get(AMQP_AUTOACK)->getBody(), PHP_EOL;

// Committing or rolling back without a transaction is a channel error
$ch2 = new AMQPChannel($cnn);
try {
    $ch2->commitTransaction();
} catch (AMQPException $e) {
    echo get_class($e), '(', $e->getCode(), '): ', $e->getMessage(), PHP_EOL;
}

$ch3 = new AMQPChannel($cnn);
try {
    $ch3->rollbackTransaction();
} catch (AMQPException $e) {
    echo get_class($e), '(', $e->getCode(), '): ', $e->getMessage(), PHP_EOL;
}

foreach (['commitTransaction', 'rollbackTransaction'] as $method) {
    try {
        $ch2->$method();
    } catch (AMQPException $e) {
        echo get_class($e), ': ', $e->getMessage(), PHP_EOL;
    }
}
?>
--EXPECT--
NULL
committed
AMQP\Exceptions\ChannelException(406): Server channel error: 406, message: PRECONDITION_FAILED - channel is not transactional
AMQP\Exceptions\ChannelException(406): Server channel error: 406, message: PRECONDITION_FAILED - channel is not transactional
AMQP\Exceptions\ChannelException: Could not commit the transaction. No channel available.
AMQP\Exceptions\ChannelException: Could not rollback the transaction. No channel available.
