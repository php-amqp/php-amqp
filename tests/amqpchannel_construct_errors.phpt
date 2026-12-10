--TEST--
AMQPChannel::__construct() - connection that is not connected or has no channel slots left
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (!getenv("PHP_AMQP_HOST")) print "skip PHP_AMQP_HOST environment variable is not set";
?>
--FILE--
<?php
$cnn = new AMQPConnection();
$cnn->setHost(getenv('PHP_AMQP_HOST'));
try {
    new AMQPChannel($cnn);
} catch (AMQPException $e) {
    echo get_class($e), ': ', $e->getMessage(), PHP_EOL;
}

$cnn->connect();
$cnn->disconnect();
try {
    new AMQPChannel($cnn);
} catch (AMQPException $e) {
    echo get_class($e), ': ', $e->getMessage(), PHP_EOL;
}

$cnn = new AMQPConnection(['channel_max' => 1]);
$cnn->setHost(getenv('PHP_AMQP_HOST'));
$cnn->connect();
$ch = new AMQPChannel($cnn);
try {
    new AMQPChannel($cnn);
} catch (AMQPException $e) {
    echo get_class($e), ': ', $e->getMessage(), PHP_EOL;
}
var_dump($ch->isConnected());
?>
--EXPECT--
AMQPConnectionException: Could not create channel. No connection available.
AMQPConnectionException: Could not create channel. No connection available.
AMQPChannelException: Could not create channel. Connection has no open channel slots remaining.
bool(true)
