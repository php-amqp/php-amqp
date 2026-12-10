--TEST--
AMQPConnectionIO::sendHeartbeat() keeps an idle connection alive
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
$cnn = new AMQPConnection(['heartbeat' => 1]);
$cnn->setHost(getenv('PHP_AMQP_HOST'));
$io = $cnn->io();

try {
    $io->sendHeartbeat();
} catch (AMQPConnectionException $e) {
    echo get_class($e), ": ", $e->getMessage(), "\n";
}

$cnn->connect();
$ch = new AMQPChannel($cnn);

// Stay out of librabbitmq for well past the broker's heartbeat timeout
$until = microtime(true) + 4;
while (microtime(true) < $until) {
    $io->sendHeartbeat();
    usleep(250000);
}

$q = new AMQPQueue($ch);
$q->setFlags(AMQP_EXCLUSIVE);
$q->declareQueue();
var_dump($cnn->isConnected());
?>
==DONE==
--EXPECT--
AMQP\Exceptions\ConnectionException: Could not send heartbeat. No connection available.
bool(true)
==DONE==
