--TEST--
AMQPChannel slots usage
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

echo 'Used channels: ', $cnn->getUsedChannels(), PHP_EOL;

$ch = new AMQP\Channel($cnn);
echo 'Used channels: ', $cnn->getUsedChannels(), PHP_EOL;

$ch = new AMQP\Channel($cnn);
echo 'Used channels: ', $cnn->getUsedChannels(), PHP_EOL;

$ch = null;
echo 'Used channels: ', $cnn->getUsedChannels(), PHP_EOL;
?>
--EXPECT--
Used channels: 0
Used channels: 1
Used channels: 1
Used channels: 0
