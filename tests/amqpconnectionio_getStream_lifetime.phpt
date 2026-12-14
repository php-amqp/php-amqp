--TEST--
AMQPConnectionIO::getStream() streams become unusable once their connection is released
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (!getenv("PHP_AMQP_HOST")) print "skip PHP_AMQP_HOST environment variable is not set";
?>
--INI--
auto_prepend_file={PWD}/_legacy_connection.php.inc
--FILE--
<?php
// Never ready, so stream_select() has a stream to wait on when it refuses a stale one
$idle = stream_socket_server('tcp://127.0.0.1:0');

function check(string $label, $stream): void
{
    global $idle;

    set_error_handler(static function (int $errno, string $message): bool {
        echo 'warning: ', $message, PHP_EOL;
        return true;
    });

    echo $label, PHP_EOL;

    $read = [$stream, $idle];
    $write = $except = null;
    // Warns twice: when building the descriptor sets and when reading the result back
    var_dump(stream_select($read, $write, $except, 0));
    var_dump(stream_socket_get_name($stream, true) !== false, feof($stream), fstat($stream) !== false);
    restore_error_handler();
}

$cnn = new AMQPConnection();
$cnn->setHost(getenv('PHP_AMQP_HOST'));
$cnn->connect();
$io = $cnn->io();

$stale = $io->getStream();
check('connected', $stale);

$cnn->disconnect();
// Likely gets the descriptor the connection used
$other = stream_socket_server('tcp://127.0.0.1:0');
check('disconnected', $stale);

$cnn->reconnect();
check('reconnected, previous stream', $stale);
$fresh = $io->getStream();
check('reconnected, new stream', $fresh);

$cnn->reconnect();
check('reconnected again, previous stream', $fresh);

// Persistent connections: released by pdisconnect() and when the connection object is destroyed
$cnn = new AMQPConnection();
$cnn->setHost(getenv('PHP_AMQP_HOST'));
$cnn->pconnect();
$stream = $cnn->io()->getStream();
$cnn->pdisconnect();
check('pdisconnected', $stream);

$cnn = new AMQPConnection();
$cnn->setHost(getenv('PHP_AMQP_HOST'));
$cnn->pconnect();
$stream = $cnn->io()->getStream();
unset($cnn);
check('persistent connection released', $stream);

// Closing a stale stream is fine
var_dump(fclose($stale));
?>
==DONE==
--EXPECTF--
connected
int(0)
bool(true)
bool(false)
bool(true)
disconnected
warning: stream_select(): The AMQP connection of this stream is closed, get a new stream
warning: stream_select(): %cannot represent a stream of type amqp_socket as a select()able descriptor
warning: stream_select(): The AMQP connection of this stream is closed, get a new stream
warning: stream_select(): %cannot represent a stream of type amqp_socket as a select()able descriptor
int(0)
bool(false)
bool(true)
bool(false)
reconnected, previous stream
warning: stream_select(): The AMQP connection of this stream is closed, get a new stream
warning: stream_select(): %cannot represent a stream of type amqp_socket as a select()able descriptor
warning: stream_select(): The AMQP connection of this stream is closed, get a new stream
warning: stream_select(): %cannot represent a stream of type amqp_socket as a select()able descriptor
int(0)
bool(false)
bool(true)
bool(false)
reconnected, new stream
int(0)
bool(true)
bool(false)
bool(true)
reconnected again, previous stream
warning: stream_select(): The AMQP connection of this stream is closed, get a new stream
warning: stream_select(): %cannot represent a stream of type amqp_socket as a select()able descriptor
warning: stream_select(): The AMQP connection of this stream is closed, get a new stream
warning: stream_select(): %cannot represent a stream of type amqp_socket as a select()able descriptor
int(0)
bool(false)
bool(true)
bool(false)
pdisconnected
warning: stream_select(): The AMQP connection of this stream is closed, get a new stream
warning: stream_select(): %cannot represent a stream of type amqp_socket as a select()able descriptor
warning: stream_select(): The AMQP connection of this stream is closed, get a new stream
warning: stream_select(): %cannot represent a stream of type amqp_socket as a select()able descriptor
int(0)
bool(false)
bool(true)
bool(false)
persistent connection released
warning: stream_select(): The AMQP connection of this stream is closed, get a new stream
warning: stream_select(): %cannot represent a stream of type amqp_socket as a select()able descriptor
warning: stream_select(): The AMQP connection of this stream is closed, get a new stream
warning: stream_select(): %cannot represent a stream of type amqp_socket as a select()able descriptor
int(0)
bool(false)
bool(true)
bool(false)
bool(true)
==DONE==
