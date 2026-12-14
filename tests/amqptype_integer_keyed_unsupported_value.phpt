--TEST--
Serializing an integer-keyed array with an unsupported value warns instead of crashing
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

$channel = new AMQP\Channel($cnn);

$queue = new AMQP\Queue($channel);
$queue->setName('args-' . bin2hex(random_bytes(16)));
$queue->setFlags(AMQP\Flags\AutoDelete::Flag);
$queue->setArguments(['x-nested' => [fopen('php://memory', 'r')]]);
$queue->declareQueue();

echo "ok\n";
?>
--EXPECTF--
Warning: AMQP\Queue::declareQueue(): Ignoring field '0' due to unsupported value type (resource) in %s on line %d
ok
