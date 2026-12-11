--TEST--
AMQPTimestamp rejects NAN and AMQPTimestamp::MAX survives serialization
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
try {
    new AMQPTimestamp(NAN);
} catch (AMQPValueException $e) {
    echo get_class($e), ": ", $e->getMessage(), "\n";
}

$cnn = new AMQPConnection();
$cnn->setHost(getenv('PHP_AMQP_HOST'));
$cnn->connect();
$ch = new AMQPChannel($cnn);

$q = new AMQPQueue($ch);
$q->setName('test.queue.' . bin2hex(random_bytes(32)));
$q->setFlags(AMQP_AUTODELETE);
$q->declareQueue();

(new AMQPExchange($ch))->publish('message', $q->getName(), null, ['headers' => ['max' => new AMQPTimestamp(AMQPTimestamp::MAX)]]);
usleep(100000);
var_dump($q->get(AMQP_AUTOACK)->getHeader('max')->getTimestamp() === (float) AMQPTimestamp::MAX);
?>
==DONE==
--EXPECT--
AMQP\Exceptions\ValueException: The timestamp parameter must be a number.
bool(true)
==DONE==
