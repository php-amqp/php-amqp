--TEST--
AMQPExchange::publish() fails instead of losing the message when the broker closed the connection over missed heartbeats
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (!getenv("PHP_AMQP_HOST")) print "skip PHP_AMQP_HOST environment variable is not set";
elseif (getenv("SKIP_SLOW_TESTS")) print "skip slow test and SKIP_SLOW_TESTS is set";
elseif (!in_array(PHP_OS_FAMILY, ['Linux', 'Windows'], true)) print "skip peer close behind pending input is only detected on Linux and Windows";
?>
--INI--
amqp.deprecate_aliases=0
error_reporting=E_ALL & ~E_DEPRECATED
--FILE--
<?php
$heartbeat = 2;
$cnn = new AMQPConnection(['heartbeat' => $heartbeat]);
$cnn->setHost(getenv('PHP_AMQP_HOST'));
$cnn->connect();
$ch = new AMQPChannel($cnn);

$queueName = 'test.queue.' . bin2hex(random_bytes(32));
$q = new AMQPQueue($ch);
$q->setName($queueName);
$q->setFlags(AMQP_AUTODELETE);
$q->declareQueue();

$ex = new AMQPExchange($ch);
$ex->publish('message 1', $queueName);

// Missing heartbeats makes the broker close the connection
sleep($heartbeat * 5);

try {
    $ex->publish('message 2', $queueName);
    echo 'message 2 published', PHP_EOL;
} catch (AMQPException $e) {
    echo get_class($e), ': ', $e->getMessage(), PHP_EOL;
}
var_dump($cnn->isConnected());

$cnn->reconnect();
$ch = new AMQPChannel($cnn);
$ex = new AMQPExchange($ch);
$ex->publish('message 3', $queueName);

$q = new AMQPQueue($ch);
$q->setName($queueName);
while ($envelope = $q->get(AMQP_AUTOACK)) {
    echo $envelope->getBody(), PHP_EOL;
}
$q->delete();
?>
==DONE==
--EXPECT--
AMQP\Exceptions\ConnectionException: connection closed unexpectedly
bool(false)
message 1
message 3
==DONE==
