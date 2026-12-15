--TEST--
AMQPQueue::setFlags(null)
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

$q = new AMQPQueue($ch);
$q->setFlags(null);
var_dump($q->getFlags())

?>
==DONE==
--EXPECTF--
Deprecated: Class AMQPQueue is deprecated, use AMQP\Queue instead in %s on line %d
int(0)
==DONE==
