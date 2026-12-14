--TEST--
AMQPConnectionIO::getStream() refuses operations that would corrupt the connection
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
$io = $cnn->io();

$ch = new AMQP\Channel($cnn);
$q = new AMQP\Queue($ch);
$q->setFlags(AMQP\Flags\Exclusive::Flag);
$q->declareQueue();
$q->consume(null, AMQP\Flags\AutoAck::Flag);
(new AMQP\Exchange($ch))->publish('intact', $q->getName());

// Make sure the delivery is waiting on the socket
$stream = $io->getStream();
$read = [$stream];
$write = $except = null;
var_dump(stream_select($read, $write, $except, 5));

var_dump(fread($stream, 8));
var_dump(fwrite($stream, 'garbage'));
var_dump(stream_set_blocking($stream, true));
var_dump(stream_socket_recvfrom($stream, 8));
var_dump(stream_socket_sendto($stream, 'garbage'));
var_dump(stream_socket_shutdown($stream, STREAM_SHUT_RDWR));
var_dump(proc_open('cat', [0 => $stream], $pipes));

// Lookups stay available
var_dump(stream_socket_get_name($stream, true) !== false);
var_dump(stream_isatty($stream));

// Nothing was consumed from or injected into the connection
$q->consume(function (AMQP\Envelope $envelope) {
    echo "received: ", $envelope->getBody(), "\n";
    return false;
}, AMQP\Flags\JustConsume::Flag);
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

Warning: stream_socket_recvfrom(): This socket operation is not allowed on the AMQP connection stream in %s on line %d
bool(false)

Warning: stream_socket_sendto(): This socket operation is not allowed on the AMQP connection stream in %s on line %d
int(-1)

Warning: stream_socket_shutdown(): This socket operation is not allowed on the AMQP connection stream in %s on line %d
bool(false)

Warning: proc_open(): %sannot represent a stream of type amqp_socket as a File Descriptor in %s on line %d
bool(false)
bool(true)
bool(false)
received: intact
bool(true)
==DONE==
