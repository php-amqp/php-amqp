--TEST--
AMQPConnection - multiple AMQPChannels per AMQPConnection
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
echo get_class($ch) . "\n";
echo $ch->isConnected() ? 'true' : 'false';
echo "\n";
$ch2 = new AMQP\Channel($cnn);
echo get_class($ch) . "\n";
echo $ch->isConnected() ? 'true' : 'false';

unset($ch2);

$ch->setPrefetchCount(10);

?>
--EXPECT--
AMQP\Channel
true
AMQP\Channel
true
