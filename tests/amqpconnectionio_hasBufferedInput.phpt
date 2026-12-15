--TEST--
AMQPConnectionIO::hasBufferedInput() reports input librabbitmq has buffered but not processed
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
$io = $cnn->io();
var_dump($io->hasBufferedInput());
$cnn->connect();

$ch = new AMQP\Channel($cnn);
$q = new AMQP\Queue($ch);
$q->setFlags(AMQP\Flags\Exclusive::Flag);
$q->declareQueue();
$q->consume(null, AMQP\Flags\AutoAck::Flag);
var_dump($io->hasBufferedInput());

$ex = new AMQP\Exchange($ch);
$ex->publish('one', $q->getName());
$ex->publish('two', $q->getName());

// Wait until both deliveries are on the socket, then read them in one go
$read = [$io->getStream()];
$write = $except = null;
stream_select($read, $write, $except, 5);
usleep(100000);

$q->consume(function (AMQP\Envelope $envelope) {
    echo "received: ", $envelope->getBody(), "\n";
    return false;
}, AMQP\Flags\JustConsume::Flag);

// The second delivery was read along with the first, so the socket is idle but data is pending
$read = [$io->getStream()];
var_dump(stream_select($read, $write, $except, 0));
var_dump($io->hasBufferedInput());

$q->consume(function (AMQP\Envelope $envelope) {
    echo "received: ", $envelope->getBody(), "\n";
    return false;
}, AMQP\Flags\JustConsume::Flag | AMQP\Flags\NonBlocking::Flag);
var_dump($io->hasBufferedInput());

$cnn->disconnect();
var_dump($io->hasBufferedInput());
?>
==DONE==
--EXPECT--
bool(false)
bool(false)
received: one
int(0)
bool(true)
received: two
bool(false)
bool(false)
==DONE==
