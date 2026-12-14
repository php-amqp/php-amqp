--TEST--
AMQPExchange channel refcount
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (!getenv("PHP_AMQP_HOST")) print "skip PHP_AMQP_HOST environment variable is not set";
?>
--INI--
auto_prepend_file={PWD}/_legacy_connection.php.inc
--FILE--
<?php
function buildExchange() {
	$cnn = new AMQPConnection();
$cnn->setHost(getenv('PHP_AMQP_HOST'));
	$cnn->connect();

	$ch = new AMQP\Channel($cnn);

	$ex = new AMQP\Exchange($ch);

	$ex->setName("refcount-testing");

	return $ex;
}

$ex = buildExchange();

echo $ex->getName() . "\n";

$ex->setType(AMQP\ExchangeType::Fanout);

$ex->declareExchange();

$ex->delete();

?>
--EXPECT--
refcount-testing
