--TEST--
AMQPExchange::setArgument() with an unsupported value and user_id of a received message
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
try {
    $ex->setArgument('x-unsupported', new stdClass());
} catch (AMQP\Exceptions\Exception $e) {
    echo get_class($e), ': ', $e->getMessage(), PHP_EOL;
}

// The broker only accepts the user_id of the connection
$q = new AMQP\Queue($ch);
$q->setFlags(AMQP\Flags\Exclusive::Flag);
$q->declareQueue();
$ex->publish('message', $q->getName(), AMQP\Flags\None::Flag, ['user_id' => $cnn->getLogin()]);
var_dump($q->get(AMQP\Flags\AutoAck::Flag)->getUserId() === $cnn->getLogin());
?>
--EXPECT--
AMQP\Exceptions\ExchangeException: The value parameter must be of type NULL, int, double or string.
bool(true)
