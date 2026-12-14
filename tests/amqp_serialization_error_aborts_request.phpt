--TEST--
Serialization errors in headers or arguments abort the request instead of sending a truncated table
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (!getenv("PHP_AMQP_HOST")) print "skip PHP_AMQP_HOST environment variable is not set";
?>
--INI--
auto_prepend_file={PWD}/_legacy_connection.php.inc
amqp.serialization_depth=2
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

$tooDeep = ['a' => ['b' => ['c' => ['d' => 1]]]];

echo "publish\n";
$ex = new AMQP\Exchange($ch);
try {
    $ex->publish('message', $q->getName(), AMQP\Flags\None::Flag, ['headers' => $tooDeep]);
} catch (AMQP\Exceptions\Exception $e) {
    echo get_class($e), ": ", $e->getMessage(), "\n";
}
usleep(200000);
var_dump($q->get(AMQP\Flags\AutoAck::Flag));

echo "declareQueue\n";
$q2 = new AMQP\Queue($ch);
$q2->setName('test.queue.' . bin2hex(random_bytes(32)));
$q2->setFlags(AMQP\Flags\AutoDelete::Flag);
$q2->setArguments($tooDeep);
try {
    $q2->declareQueue();
} catch (AMQP\Exceptions\Exception $e) {
    echo get_class($e), ": ", $e->getMessage(), "\n";
}

$passive = new AMQP\Queue(new AMQP\Channel($cnn));
$passive->setName($q2->getName());
$passive->setFlags(AMQP\Flags\Passive::Flag);
try {
    $passive->declareQueue();
    echo "queue was declared\n";
} catch (AMQP\Exceptions\QueueException $e) {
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
