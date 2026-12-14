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
auto_prepend_file={PWD}/_legacy_connection.php.inc
--FILE--
<?php
$heartbeat = 2;
$cnn = new AMQPConnection(['heartbeat' => $heartbeat]);
$cnn->setHost(getenv('PHP_AMQP_HOST'));
$cnn->connect();
$ch = new AMQP\Channel($cnn);

$queueName = 'test.queue.' . bin2hex(random_bytes(32));
$q = new AMQP\Queue($ch);
$q->setName($queueName);
$q->setFlags(AMQP\Flags\AutoDelete::Flag);
$q->declareQueue();

$ex = new AMQP\Exchange($ch);
$ex->publish('message 1', $queueName);

// Missing heartbeats makes the broker close the connection
sleep($heartbeat * 5);

try {
    $ex->publish('message 2', $queueName);
    echo 'message 2 published', PHP_EOL;
} catch (AMQP\Exceptions\Exception $e) {
    echo get_class($e), ': ', $e->getMessage(), PHP_EOL;
}
var_dump($cnn->isConnected());

$cnn->reconnect();
$ch = new AMQP\Channel($cnn);
$ex = new AMQP\Exchange($ch);
$ex->publish('message 3', $queueName);

$q = new AMQP\Queue($ch);
$q->setName($queueName);
while ($envelope = $q->get(AMQP\Flags\AutoAck::Flag)) {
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
