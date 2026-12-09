--TEST--
AMQPConnectionInternals::sendHeartbeat() keeps an idle connection alive
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (!getenv("PHP_AMQP_HOST")) print "skip PHP_AMQP_HOST environment variable is not set";
?>
--FILE--
<?php
$cnn = new AMQPConnection(['heartbeat' => 1]);
$cnn->setHost(getenv('PHP_AMQP_HOST'));
$internals = $cnn->expose();

try {
    $internals->sendHeartbeat();
} catch (AMQPConnectionException $e) {
    echo get_class($e), ": ", $e->getMessage(), "\n";
}

$cnn->connect();
$ch = new AMQPChannel($cnn);

// Stay out of librabbitmq for well past the broker's heartbeat timeout
$until = microtime(true) + 4;
while (microtime(true) < $until) {
    $internals->sendHeartbeat();
    usleep(250000);
}

$q = new AMQPQueue($ch);
$q->setFlags(AMQP_EXCLUSIVE);
$q->declareQueue();
var_dump($cnn->isConnected());
?>
==DONE==
--EXPECT--
AMQPConnectionException: Could not send heartbeat. No connection available.
bool(true)
==DONE==
