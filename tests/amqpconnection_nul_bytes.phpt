--TEST--
AMQPConnection rejects NUL bytes in settings librabbitmq reads as C strings, without echoing the value
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
?>
--INI--
error_reporting=E_ALL & ~E_DEPRECATED
--FILE--
<?php
$secret = "s3cr3t\0tail";

function attempt(callable $callback): void {
    try {
        $callback();
        echo "no exception\n";
    } catch (Throwable $e) {
        echo get_class($e), ": ", $e->getMessage(), "\n";
        if (str_contains($e->getMessage(), 's3cr3t') || str_contains($e->getMessage(), 'tail')) {
            echo "message leaks the value\n";
        }
    }
}

$parameters = [
    'login' => 'setLogin',
    'password' => 'setPassword',
    'host' => 'setHost',
    'vhost' => 'setVhost',
    'connection_name' => 'setConnectionName',
    'cacert' => 'setCACert',
    'cert' => 'setCert',
    'key' => 'setKey',
];

echo "constructor\n";
foreach ($parameters as $name => $_) {
    attempt(fn () => new AMQPConnection([$name => $secret]));
}

echo "setters keep the previous value\n";
$connection = new AMQPConnection(['host' => 'previous', 'connection_name' => 'previous', 'cacert' => 'previous']);
foreach ($parameters as $_ => $setter) {
    attempt(fn () => $connection->{$setter}($secret));
}
var_dump($connection->getHost(), $connection->getConnectionName(), $connection->getCACert());

echo "connection_name keeps its full value\n";
var_dump((new AMQPConnection(['connection_name' => 'name']))->getConnectionName());

echo "rejected before connecting\n";
$server = stream_socket_server('tcp://127.0.0.1:0');
$port = (int) substr(strrchr(stream_socket_get_name($server, false), ':'), 1);
attempt(function () use ($port) {
    $connection = new AMQPConnection(['host' => "127.0.0.1\0x", 'port' => $port]);
    $connection->connect();
});
attempt(function () use ($port) {
    $connection = new AMQPConnection(['port' => $port]);
    $connection->setHost("127.0.0.1\0x");
    $connection->pconnect();
});
$read = [$server];
$write = $except = null;
var_dump(stream_select($read, $write, $except, 0, 200000));
?>
==DONE==
--EXPECT--
constructor
AMQP\Exceptions\ConnectionException: Parameter 'login' must not contain NUL bytes.
AMQP\Exceptions\ConnectionException: Parameter 'password' must not contain NUL bytes.
AMQP\Exceptions\ConnectionException: Parameter 'host' must not contain NUL bytes.
AMQP\Exceptions\ConnectionException: Parameter 'vhost' must not contain NUL bytes.
AMQP\Exceptions\ConnectionException: Parameter 'connection_name' must not contain NUL bytes.
AMQP\Exceptions\ConnectionException: Parameter 'cacert' must not contain NUL bytes.
AMQP\Exceptions\ConnectionException: Parameter 'cert' must not contain NUL bytes.
AMQP\Exceptions\ConnectionException: Parameter 'key' must not contain NUL bytes.
setters keep the previous value
AMQP\Exceptions\ConnectionException: Parameter 'login' must not contain NUL bytes.
AMQP\Exceptions\ConnectionException: Parameter 'password' must not contain NUL bytes.
AMQP\Exceptions\ConnectionException: Parameter 'host' must not contain NUL bytes.
AMQP\Exceptions\ConnectionException: Parameter 'vhost' must not contain NUL bytes.
AMQP\Exceptions\ConnectionException: Parameter 'connection_name' must not contain NUL bytes.
AMQP\Exceptions\ConnectionException: Parameter 'cacert' must not contain NUL bytes.
AMQP\Exceptions\ConnectionException: Parameter 'cert' must not contain NUL bytes.
AMQP\Exceptions\ConnectionException: Parameter 'key' must not contain NUL bytes.
string(8) "previous"
string(8) "previous"
string(8) "previous"
connection_name keeps its full value
string(4) "name"
rejected before connecting
AMQP\Exceptions\ConnectionException: Parameter 'host' must not contain NUL bytes.
AMQP\Exceptions\ConnectionException: Parameter 'host' must not contain NUL bytes.
int(0)
==DONE==
