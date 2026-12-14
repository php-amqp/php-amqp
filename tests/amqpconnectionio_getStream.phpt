--TEST--
AMQPConnectionIO::getStream() returns a selectable stream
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
var_dump($io->getStream());

$cnn->connect();
$socket = $io->getStream();
var_dump(get_resource_type($socket));
var_dump(stream_get_meta_data($socket)['stream_type']);

$ch = new AMQP\Channel($cnn);
$q = new AMQP\Queue($ch);
$q->setFlags(AMQP\Flags\Exclusive::Flag);
$q->declareQueue();
$q->consume(null, AMQP\Flags\AutoAck::Flag);

$read = [$socket];
$write = $except = null;
echo "idle: ", stream_select($read, $write, $except, 0), "\n";

(new AMQP\Exchange($ch))->publish('hello', $q->getName());

$read = [$socket];
echo "after publish: ", stream_select($read, $write, $except, 5), "\n";

$q->consume(function (AMQP\Envelope $envelope) {
    echo "received: ", $envelope->getBody(), "\n";
    return false;
}, AMQP\Flags\JustConsume::Flag);

// Closing the stream must not close the connection socket
fclose($socket);
unset($socket);
var_dump($cnn->isConnected());
(new AMQP\Exchange($ch))->publish('again', $q->getName());
$q->consume(function (AMQP\Envelope $envelope) {
    echo "received: ", $envelope->getBody(), "\n";
    return false;
}, AMQP\Flags\JustConsume::Flag);

$cnn->disconnect();
var_dump($io->getStream());
?>
==DONE==
--EXPECT--
NULL
string(6) "stream"
string(11) "amqp_socket"
idle: 0
after publish: 1
received: hello
bool(true)
received: again
NULL
==DONE==
