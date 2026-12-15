--TEST--
AMQPChannel::commitTransaction() and AMQPChannel::rollbackTransaction()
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

$ch->startTransaction();
$ex->publish('rolled back', $q->getName());
$ch->rollbackTransaction();
var_dump($q->get());

$ex->publish('committed', $q->getName());
$ch->commitTransaction();
echo $q->get(AMQP\Flags\AutoAck::Flag)->getBody(), PHP_EOL;

// Committing or rolling back without a transaction is a channel error
$ch2 = new AMQP\Channel($cnn);
try {
    $ch2->commitTransaction();
} catch (AMQP\Exceptions\Exception $e) {
    echo get_class($e), '(', $e->getCode(), '): ', $e->getMessage(), PHP_EOL;
}

$ch3 = new AMQP\Channel($cnn);
try {
    $ch3->rollbackTransaction();
} catch (AMQP\Exceptions\Exception $e) {
    echo get_class($e), '(', $e->getCode(), '): ', $e->getMessage(), PHP_EOL;
}

foreach (['commitTransaction', 'rollbackTransaction'] as $method) {
    try {
        $ch2->$method();
    } catch (AMQP\Exceptions\Exception $e) {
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
