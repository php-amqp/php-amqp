--TEST--
AMQPConnectionIO::getStream() refuses reads, writes and blocking mode changes
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (!getenv("PHP_AMQP_HOST")) print "skip PHP_AMQP_HOST environment variable is not set";
?>
--FILE--
<?php
$cnn = new AMQPConnection();
$cnn->setHost(getenv('PHP_AMQP_HOST'));
$cnn->connect();
$io = $cnn->io();

$ch = new AMQPChannel($cnn);
$q = new AMQPQueue($ch);
$q->setFlags(AMQP_EXCLUSIVE);
$q->declareQueue();
$q->consume(null, AMQP_AUTOACK);
(new AMQPExchange($ch))->publish('intact', $q->getName());

// Make sure the delivery is waiting on the socket
$stream = $io->getStream();
$read = [$stream];
$write = $except = null;
var_dump(stream_select($read, $write, $except, 5));

var_dump(fread($stream, 8));
var_dump(fwrite($stream, 'garbage'));
var_dump(stream_set_blocking($stream, true));

// Nothing was consumed from or injected into the connection
$q->consume(function (AMQPEnvelope $envelope) {
    echo "received: ", $envelope->getBody(), "\n";
    return false;
}, AMQP_JUST_CONSUME);
var_dump($cnn->isConnected());
?>
==DONE==
--EXPECTF--
int(1)

Warning: fread(): Reading from the AMQP connection stream is not allowed in %s on line %d
bool(false)

Warning: fwrite(): Writing to the AMQP connection stream is not allowed in %s on line %d
bool(false)

Warning: stream_set_blocking(): Changing the blocking mode of the AMQP connection stream is not allowed in %s on line %d
bool(false)
received: intact
bool(true)
==DONE==
