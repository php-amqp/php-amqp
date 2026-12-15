--TEST--
AMQPQueue::consume from nonexistent queue
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (!getenv("PHP_AMQP_HOST")) print "skip PHP_AMQP_HOST environment variable is not set";
?>
--INI--
auto_prepend_file={PWD}/_legacy_connection.php.inc
--FILE--
<?php
function noop () {return false;}

$cnn = new AMQPConnection();
$cnn->setHost(getenv('PHP_AMQP_HOST'));
$cnn->setReadTimeout(10); // both are empirical values that should be far enough to deal with busy RabbitMQ broker
$cnn->setWriteTimeout(10);
$cnn->connect();

$ch = new AMQP\Channel($cnn);

// Declare a new exchange
$ex = new AMQP\Exchange($ch);
$ex->setName('exchange-' . bin2hex(random_bytes(32)));
$ex->setType(AMQP\ExchangeType::Fanout);
$ex->declareExchange();

// Create a new queue
$q = new AMQP\Queue($ch);
$q->setName('nonexistent-' . bin2hex(random_bytes(32)));

try {
	$q->consume('noop');
} catch (Exception $e) {
	echo get_class($e), "({$e->getCode()}): ", $e->getMessage();
}

?>
--EXPECTF--
AMQP\Exceptions\QueueException(404): Server channel error: 404, message: NOT_FOUND - no queue 'nonexistent-%s' in vhost '/'
