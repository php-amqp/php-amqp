--TEST--
Upgrade to RabbitMQ 3.1.0-1: AMQPConnectionException: connection closed unexpectedly (2)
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

$channel = new AMQP\Channel($cnn);

$exchange = new AMQP\Exchange($channel);
$exchange->setName('exchange' . bin2hex(random_bytes(32)));
$exchange->setType(AMQP\ExchangeType::Topic);
$exchange->declareExchange();

$queue = new AMQP\Queue($channel);
$queue->setName('queue1' . bin2hex(random_bytes(32)));
$queue->declareQueue();
$queue->bind($exchange->getName(), '#');

$exchange->publish('body1', 'routing.1');
$exchange->publish('body2', 'routing.1');

$msg = $queue->get(AMQP\Flags\AutoAck::Flag);
var_dump($msg->getBody());

$msg = $queue->get(AMQP\Flags\AutoAck::Flag);
var_dump($msg->getBody());

?>
==DONE==
--EXPECT--
string(5) "body1"
string(5) "body2"
==DONE==
