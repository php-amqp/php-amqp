--TEST--
AMQPConnection setTimeout out of range
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
?>
--INI--
auto_prepend_file={PWD}/../_legacy_connection.php.inc
--FILE--
<?php
$cnn = new AMQPConnection();
try {
	$cnn->setTimeout(-1);
} catch (Exception $e) {
	echo get_class($e);
	echo PHP_EOL;
    echo $e->getMessage();
}
?>
--EXPECTF--
Deprecated: Method AMQPConnection::setTimeout() is deprecated%S in %s on line 4
AMQP\Exceptions\ConnectionException
Parameter 'timeout' must be greater than or equal to zero.
