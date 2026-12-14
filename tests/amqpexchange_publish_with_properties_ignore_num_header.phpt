--TEST--
AMQPExchange publish with properties - ignore numeric keys in headers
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
$ex->setName("exchange-" . bin2hex(random_bytes(32)));
$ex->setType(AMQP\ExchangeType::Fanout);
$ex->declareExchange();


var_dump($ex->publish('message', 'routing.key', AMQP\Flags\None::Flag, array('headers' => 'ignored')));
var_dump($ex->publish('message', 'routing.key', AMQP\Flags\None::Flag, array('headers' => array(2 => 'ignore_me'))));

$ex->delete();


?>
--EXPECTF--
Warning: AMQP\Exchange::publish(): Ignoring non-string header field '0' in %s on line %d
NULL

Warning: AMQP\Exchange::publish(): Ignoring non-string header field '2' in %s on line %d
NULL
