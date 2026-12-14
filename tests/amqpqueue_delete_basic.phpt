--TEST--
AMQPQueue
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

$ex = new AMQP\Exchange($ch);
$ex->setName('exchange-' . bin2hex(random_bytes(32)));
$ex->setType(AMQP\ExchangeType::Fanout);
$ex->declareExchange();

$queue = new AMQP\Queue($ch);
$queue->setName("queue-" . bin2hex(random_bytes(32)));
$queue->declareQueue();
$queue->bind($ex->getName());

var_dump($queue->delete());
var_dump($queue->delete(AMQP\Flags\None::Flag));

$queue->declareQueue();
$queue->bind($ex->getName());

$ex->publish('test 1');
$ex->publish('test 2');
$ex->publish('test 3');

var_dump($queue->delete());

$ex->publish('test 1');
$ex->publish('test 2');
$ex->publish('test 3');

var_dump($queue->delete());

$ex->delete();
?>
--EXPECT--
int(0)
int(0)
int(3)
int(0)
