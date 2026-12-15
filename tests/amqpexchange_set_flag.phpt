--TEST--
AMQPExchange set flag string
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

$ex = new AMQPExchange($ch);

echo $ex->getFlags();
$ex->setFlags("2");
echo $ex->getFlags();

$ex->setFlags(NULL);
echo $ex->getFlags();

$ex->setFlags(2);
echo $ex->getFlags();

?>
--EXPECTF--
Deprecated: Class AMQPExchange is deprecated, use AMQP\Exchange instead in %s on line %d
0202