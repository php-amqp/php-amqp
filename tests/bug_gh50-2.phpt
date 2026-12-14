--TEST--
Channel creation race condition (https://github.com/pdezwart/php-amqp/issues/50) (2)
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (!getenv("PHP_AMQP_HOST")) print "skip PHP_AMQP_HOST environment variable is not set";
?>
--INI--
amqp.deprecate_aliases=0
--FILE--
<?php
$cnn = new AMQPConnection();
$cnn->setHost(getenv('PHP_AMQP_HOST'));
$cnn->connect();

for ($i = 0; $i < 3; $i++) {

    $channel = new AMQP\Channel($cnn);
    var_dump($channel->getChannelId());

    $queue = new AMQP\Queue($channel);
    $queue->setName('test' . $i);

    $queue->declareQueue();
    $queue->delete();

	unset($queue);
	unset($channel);
}
?>
==DONE==
--EXPECT--
int(1)
int(1)
int(1)
==DONE==
