--TEST--
AMQPExchange::setArgument() with an unsupported value and user_id of a received message
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (!getenv("PHP_AMQP_HOST")) print "skip PHP_AMQP_HOST environment variable is not set";
?>
--INI--
amqp.deprecate_aliases=0
error_reporting=E_ALL & ~E_DEPRECATED
--FILE--
<?php
$cnn = new AMQPConnection();
$cnn->setHost(getenv('PHP_AMQP_HOST'));
$cnn->connect();
$ch = new AMQPChannel($cnn);

$ex = new AMQPExchange($ch);
try {
    $ex->setArgument('x-unsupported', new stdClass());
} catch (AMQPException $e) {
    echo get_class($e), ': ', $e->getMessage(), PHP_EOL;
}

// The broker only accepts the user_id of the connection
$q = new AMQPQueue($ch);
$q->setFlags(AMQP_EXCLUSIVE);
$q->declareQueue();
$ex->publish('message', $q->getName(), AMQP_NOPARAM, ['user_id' => $cnn->getLogin()]);
var_dump($q->get(AMQP_AUTOACK)->getUserId() === $cnn->getLogin());
?>
--EXPECT--
AMQP\Exceptions\ExchangeException: The value parameter must be of type NULL, int, double or string.
bool(true)
