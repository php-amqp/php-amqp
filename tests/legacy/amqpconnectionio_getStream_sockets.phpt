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
?>
==DONE==
--EXPECT--
bool(true)
int(0)
bool(true)
==DONE==
