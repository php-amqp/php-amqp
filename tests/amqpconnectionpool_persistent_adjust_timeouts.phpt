--TEST--
AMQP\ConnectionPool keeps persistent connections with different timeouts open side by side
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (!getenv("PHP_AMQP_HOST")) print "skip PHP_AMQP_HOST environment variable is not set";
elseif (!is_dir('/proc/self/fd')) print "skip /proc/self/fd is required to count open sockets";
?>
--FILE--
<?php
use AMQP\ConnectionInfo;
use AMQP\ConnectionPool;

function sockets(): int
{
    $count = 0;
    foreach (scandir('/proc/self/fd') as $fd) {
        $count += str_starts_with((string) @readlink('/proc/self/fd/' . $fd), 'socket:') ? 1 : 0;
    }

    return $count;
}

$info = ConnectionInfo::create([
    'host' => getenv('PHP_AMQP_HOST'),
    'persistent' => true,
    'readTimeout' => 1,
    'connectionName' => 'persistent-adjust-' . getmypid(),
]);

$pool = new ConnectionPool();
$connection = $pool->connect($info);
$channel = new AMQP\Channel($connection);

$connection->adjustReadTimeout(10);
echo $connection === $pool->connect($info->readTimeout(10)) ? 'same' : 'other', PHP_EOL;

// The info the connection was opened with gets a separate persistent connection
$original = $pool->connect($info);
echo $connection === $original ? 'same' : 'other', PHP_EOL;
var_dump($original->isConnected(), $original->getConnectionInfo()->readTimeout, $connection->getUsedChannels());

// A persistent connection is checked out by one pool at a time, whatever timeouts it was opened with
foreach ([$info, $info->readTimeout(10)] as $checkedOut) {
    try {
        (new ConnectionPool())->connect($checkedOut);
    } catch (AMQP\Exceptions\ConnectionException $e) {
        echo $e->getMessage(), PHP_EOL;
    }
}

// Released persistent connections are reused with the requested timeouts
unset($channel, $connection, $original, $pool);
$sockets = sockets();

$pool = new ConnectionPool();
$first = $pool->connect($info->readTimeout(3));
$second = $pool->connect($info->readTimeout(4));
var_dump($first->isConnected(), $second->isConnected(), $first !== $second, sockets() === $sockets);
var_dump($first->getConnectionInfo()->readTimeout, $second->getConnectionInfo()->readTimeout);

// Adjusting a persistent connection to the timeouts of another one of the pool is rejected
try {
    $second->adjustReadTimeout(3);
} catch (AMQP\Exceptions\ConnectionException $e) {
    echo $e->getMessage(), PHP_EOL;
}

// Only when both are in use, a third one is opened
$third = $pool->connect($info);
var_dump($third->isConnected(), sockets() === $sockets + 1);
?>
--EXPECT--
same
other
bool(true)
float(1)
int(1)
There are already established persistent connection to the same resource.
There are already established persistent connection to the same resource.
bool(true)
bool(true)
bool(true)
bool(true)
float(3)
float(4)
Could not adjust read timeout. The pool already holds another connection for the adjusted connection info.
bool(true)
bool(true)
