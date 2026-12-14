--TEST--
AMQPChannel reuses channel slots freed below the number of used channels
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (!getenv("PHP_AMQP_HOST")) print "skip PHP_AMQP_HOST environment variable is not set";
?>
--INI--
auto_prepend_file={PWD}/_legacy_connection.php.inc
--FILE--
<?php
$cnn = new AMQPConnection(['channel_max' => 2]);
$cnn->setHost(getenv('PHP_AMQP_HOST'));
$cnn->connect();

$first = new AMQP\Channel($cnn);
$second = new AMQP\Channel($cnn);
var_dump($first->getChannelId(), $second->getChannelId());

$first->close();
unset($first);
var_dump($cnn->getUsedChannels());

$third = new AMQP\Channel($cnn);
var_dump($third->getChannelId());
var_dump($cnn->getUsedChannels());

try {
    new AMQP\Channel($cnn);
} catch (AMQP\Exceptions\ChannelException $e) {
    echo $e->getMessage(), "\n";
}
?>
==DONE==
--EXPECT--
int(1)
int(2)
int(1)
int(1)
int(2)
Could not create channel. Connection has no open channel slots remaining.
==DONE==
