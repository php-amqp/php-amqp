--TEST--
Serialization errors in headers or arguments abort the request instead of sending a truncated table
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (!getenv("PHP_AMQP_HOST")) print "skip PHP_AMQP_HOST environment variable is not set";
?>
--INI--
amqp.deprecate_aliases=0
error_reporting=E_ALL & ~E_DEPRECATED
amqp.serialization_depth=2
--FILE--
<?php
$cnn = new AMQPConnection();
$cnn->setHost(getenv('PHP_AMQP_HOST'));
$cnn->connect();
$ch = new AMQPChannel($cnn);

$q = new AMQPQueue($ch);
$q->setName('test.queue.' . bin2hex(random_bytes(32)));
$q->setFlags(AMQP_AUTODELETE);
$q->declareQueue();

$tooDeep = ['a' => ['b' => ['c' => ['d' => 1]]]];

echo "publish\n";
$ex = new AMQPExchange($ch);
try {
    $ex->publish('message', $q->getName(), null, ['headers' => $tooDeep]);
} catch (AMQPException $e) {
    echo get_class($e), ": ", $e->getMessage(), "\n";
}
usleep(200000);
var_dump($q->get(AMQP_AUTOACK));

echo "declareQueue\n";
$q2 = new AMQPQueue($ch);
$q2->setName('test.queue.' . bin2hex(random_bytes(32)));
$q2->setFlags(AMQP_AUTODELETE);
$q2->setArguments($tooDeep);
try {
    $q2->declareQueue();
} catch (AMQPException $e) {
    echo get_class($e), ": ", $e->getMessage(), "\n";
}

$passive = new AMQPQueue(new AMQPChannel($cnn));
$passive->setName($q2->getName());
$passive->setFlags(AMQP_PASSIVE);
try {
    $passive->declareQueue();
    echo "queue was declared\n";
} catch (AMQPQueueException $e) {
    echo "queue was not declared\n";
}
?>
==DONE==
--EXPECT--
publish
AMQP\Exceptions\Exception: Maximum serialization depth of 2 reached while serializing value
NULL
declareQueue
AMQP\Exceptions\Exception: Maximum serialization depth of 2 reached while serializing value
queue was not declared
==DONE==
