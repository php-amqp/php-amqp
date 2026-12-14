--TEST--
AMQPQueue::consume() releases the value returned by the callback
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

$q = new AMQP\Queue($ch);
$q->setName('test.queue.' . bin2hex(random_bytes(32)));
$q->setFlags(AMQP\Flags\AutoDelete::Flag);
$q->declareQueue();

$ex = new AMQP\Exchange($ch);
for ($i = 0; $i < 50; $i++) {
    $ex->publish('message', $q->getName());
}

$received = 0;
$before = memory_get_usage();
$q->consume(function (AMQP\Envelope $env, AMQP\Queue $q) use (&$received) {
    $q->ack($env->getDeliveryTag());
    if (++$received === 50) {
        return false;
    }
    // Any value other than false continues consuming and must not be leaked
    return str_repeat('x', 100000);
});
$growth = memory_get_usage() - $before;

var_dump($received);
var_dump($growth < 1000000);
?>
==DONE==
--EXPECT--
int(50)
bool(true)
==DONE==
