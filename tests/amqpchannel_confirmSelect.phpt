--TEST--
AMQPChannel::confirmSelect()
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

$ch->confirmSelect();
echo 'confirm.select: OK', PHP_EOL;

try {
    $ch->startTransaction();
} catch (Exception $e) {
    echo get_class($e), "({$e->getCode()}): " . $e->getMessage(), PHP_EOL;
}

$ch = new AMQP\Channel($cnn);
$ch->startTransaction();
echo 'transaction.start: OK', PHP_EOL;

try {
    $ch->confirmSelect();
} catch (Exception $e) {
    echo get_class($e), "({$e->getCode()}): " . $e->getMessage(), PHP_EOL;
}


?>
--EXPECT--
confirm.select: OK
AMQP\Exceptions\ChannelException(406): Server channel error: 406, message: PRECONDITION_FAILED - cannot switch from confirm to tx mode
transaction.start: OK
AMQP\Exceptions\ChannelException(406): Server channel error: 406, message: PRECONDITION_FAILED - cannot switch from tx to confirm mode
