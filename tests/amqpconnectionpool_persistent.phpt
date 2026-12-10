--TEST--
AMQP\ConnectionPool keeps persistent connections open for the next request and closes them on disconnect()
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (!getenv("PHP_AMQP_HOST")) print "skip PHP_AMQP_HOST environment variable is not set";
?>
--FILE--
<?php
use AMQP\ConnectionInfo;
use AMQP\ConnectionPool;

$info = ConnectionInfo::create(['host' => getenv('PHP_AMQP_HOST'), 'persistent' => true, 'connectionName' => 'persistent-' . getmypid()]);

$pool = new ConnectionPool();
$connection = $pool->connect($info);
$channel = new AMQP\Channel($connection);
var_dump($connection->isConnected(), $connection->getConnectionInfo()->persistent);

// Releasing the pool and the connection keeps the persistent connection open for reuse
unset($channel, $connection, $pool);

$pool = new ConnectionPool();
$connection = $pool->connect($info);
var_dump($connection->isConnected(), $connection->getUsedChannels());

// A persistent connection is checked out by one pool at a time
try {
    (new ConnectionPool())->connect($info);
} catch (AMQP\Exceptions\ConnectionException $e) {
    echo $e->getMessage(), PHP_EOL;
}

$pool->disconnect($connection);
var_dump($connection->isConnected());

// disconnect() closed it for good, so this opens a fresh one
$connection = (new ConnectionPool())->connect($info);
var_dump($connection->isConnected());
?>
--EXPECT--
bool(true)
bool(true)
bool(true)
int(0)
There are already established persistent connection to the same resource.
bool(false)
bool(true)
