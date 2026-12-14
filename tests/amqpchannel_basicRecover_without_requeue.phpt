--TEST--
AMQPChannel::basicRecover() - RabbitMQ does not implement recovering without requeue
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
try {
    $ch->basicRecover(false);
} catch (AMQP\Exceptions\Exception $e) {
    echo get_class($e), '(', $e->getCode(), '): ', $e->getMessage(), PHP_EOL;
}
var_dump($cnn->isConnected());
?>
--EXPECTF--
%s(540): Server connection error: 540, message: NOT_IMPLEMENTED - %s
bool(false)
