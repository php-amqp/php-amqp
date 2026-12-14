--TEST--
AMQPExchange::unbind with arguments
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

// Declare a new exchange
$ex = new AMQP\Exchange($ch);
$ex->setName('exchange-unbind-' . bin2hex(random_bytes(32)));
$ex->setType(AMQP\ExchangeType::Fanout);
$ex->declareExchange();

// Declare a new exchange
$ex2 = new AMQP\Exchange($ch);
$ex2->setName('exchange2-exchange-unbind-' . bin2hex(random_bytes(32)));
$ex2->setType(AMQP\ExchangeType::Fanout);
$ex2->declareExchange();

$time = microtime(true);

var_dump($ex->bind($ex2->getName(), 'test', array('test' => 'passed', 'at' => $time)));

var_dump($ex->unbind($ex2->getName(), 'test', array('test' => 'passed', 'at' => $time)));
var_dump($ex->unbind($ex2->getName(), 'test', array('test' => 'passed', 'at' => $time)));

?>
--EXPECT--
NULL
NULL
NULL