--TEST--
AMQPChannel::__construct() - connection that is not connected or has no channel slots left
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
try {
    new AMQP\Channel($cnn);
} catch (AMQP\Exceptions\Exception $e) {
    echo get_class($e), ': ', $e->getMessage(), PHP_EOL;
}

$cnn->connect();
$cnn->disconnect();
try {
    new AMQP\Channel($cnn);
} catch (AMQP\Exceptions\Exception $e) {
    echo get_class($e), ': ', $e->getMessage(), PHP_EOL;
}

$cnn = new AMQPConnection(['channel_max' => 1]);
$cnn->setHost(getenv('PHP_AMQP_HOST'));
$cnn->connect();
$ch = new AMQP\Channel($cnn);
try {
    new AMQP\Channel($cnn);
} catch (AMQP\Exceptions\Exception $e) {
    echo get_class($e), ': ', $e->getMessage(), PHP_EOL;
}
var_dump($ch->isConnected());
?>
--EXPECT--
AMQP\Exceptions\ConnectionException: Could not create channel. No connection available.
AMQP\Exceptions\ConnectionException: Could not create channel. No connection available.
AMQP\Exceptions\ChannelException: Could not create channel. Connection has no open channel slots remaining.
bool(true)
