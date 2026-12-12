--TEST--
AMQPConnectionIO::getStream() works with ext/sockets
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (!getenv("PHP_AMQP_HOST")) print "skip PHP_AMQP_HOST environment variable is not set";
elseif (!extension_loaded("sockets")) print "skip sockets extension is not loaded";
?>
--INI--
amqp.deprecate_aliases=0
error_reporting=E_ALL & ~E_DEPRECATED
--FILE--
<?php
$cnn = new AMQPConnection();
$cnn->setHost(getenv('PHP_AMQP_HOST'));
$io = $cnn->io();
$cnn->connect();

$socket = socket_import_stream($io->getStream());
var_dump(socket_get_option($socket, SOL_SOCKET, SO_TYPE) === SOCK_STREAM);

$read = [$socket];
$write = $except = null;
var_dump(socket_select($read, $write, $except, 0));

// Destroying the imported socket must not close the connection socket
unset($socket);
gc_collect_cycles();
$ch = new AMQPChannel($cnn);
$q = new AMQPQueue($ch);
$q->setFlags(AMQP_EXCLUSIVE);
$q->declareQueue();
var_dump($cnn->isConnected());

// A stream retained across reconnecting is not imported, a new one is
$stale = $io->getStream();
$cnn->reconnect();
set_error_handler(static function (int $errno, string $message): bool {
    echo 'warning: ', $message, PHP_EOL;
    return true;
}, E_ALL & ~E_DEPRECATED);
var_dump(socket_import_stream($stale));

$read = [socket_import_stream($io->getStream())];
var_dump(socket_select($read, $write, $except, 0));
?>
==DONE==
--EXPECTF--
bool(true)
int(0)
bool(true)
warning: socket_import_stream(): The AMQP connection of this stream is closed, get a new stream
warning: socket_import_stream(): %cannot represent a stream of type amqp_socket as a %s
bool(false)
int(0)
==DONE==
