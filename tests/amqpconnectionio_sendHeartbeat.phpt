--TEST--
AMQPConnectionIO::sendHeartbeat() keeps an idle connection alive
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (!getenv("PHP_AMQP_HOST")) print "skip PHP_AMQP_HOST environment variable is not set";
?>
--INI--
auto_prepend_file={PWD}/_legacy_connection.php.inc
--FILE--
<?php
$cnn = new AMQPConnection(['heartbeat' => 1]);
$cnn->setHost(getenv('PHP_AMQP_HOST'));
$io = $cnn->io();

try {
    $io->sendHeartbeat();
} catch (AMQP\Exceptions\ConnectionException $e) {
    echo get_class($e), ": ", $e->getMessage(), "\n";
}

$cnn->connect();
$ch = new AMQP\Channel($cnn);

// Stay out of librabbitmq for well past the broker's heartbeat timeout
$until = microtime(true) + 4;
while (microtime(true) < $until) {
    $io->sendHeartbeat();
    usleep(250000);
}

$q = new AMQP\Queue($ch);
$q->setFlags(AMQP\Flags\Exclusive::Flag);
$q->declareQueue();
var_dump($cnn->isConnected());
?>
==DONE==
--EXPECT--
AMQP\Exceptions\ConnectionException: Could not send heartbeat. No connection available.
bool(true)
==DONE==
