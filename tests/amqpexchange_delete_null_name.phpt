--TEST--
AMQPExchange::delete with explicit null as exchange name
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
$chan = new AMQP\Channel($cnn);

$ex = new AMQP\Exchange($chan);
$ex->setName('test.queue.' . bin2hex(random_bytes(32)));
$ex->setType(AMQP\ExchangeType::Direct);
$ex->declareExchange();

$ex->delete(null, AMQP\Flags\None::Flag);

// Deleting with explicit null deleted the current exchange, so we should be able to redeclare
$ex->setType(AMQP\ExchangeType::Fanout);
$ex->declare();
$ex->delete();
?>
==DONE==
--EXPECT--
==DONE==
