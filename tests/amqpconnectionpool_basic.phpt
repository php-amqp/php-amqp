--TEST--
AMQP\ConnectionPool opens connections, shares them for equal connection info and closes them
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (!getenv("PHP_AMQP_HOST")) print "skip PHP_AMQP_HOST environment variable is not set";
?>
--FILE--
<?php
use AMQP\Channel;
use AMQP\ConnectionInfo;
use AMQP\ConnectionPool;

$info = ConnectionInfo::create(['host' => getenv('PHP_AMQP_HOST'), 'heartbeatInterval' => 10]);
$pool = new ConnectionPool();

$connection = $pool->connect(connectionInfo: $info);
var_dump(get_class($connection), $connection->isConnected(), $connection->getConnectionInfo() === $info);

echo 'same info: ', $connection === $pool->connect($info) ? 'same' : 'other', PHP_EOL;
echo 'equal info: ', $connection === $pool->connect(ConnectionInfo::create(['host' => getenv('PHP_AMQP_HOST'), 'heartbeatInterval' => 10])) ? 'same' : 'other', PHP_EOL;
$other = $pool->connect($info->connectionName('other'));
echo 'different info: ', $connection === $other ? 'same' : 'other', PHP_EOL;
echo 'other pool: ', $connection === (new ConnectionPool())->connect($info) ? 'same' : 'other', PHP_EOL;

var_dump($connection->getHeartbeatInterval(), $connection->getMaxChannels(), $connection->getMaxFrameSize() > 0);

$channel = new Channel($connection);
var_dump($channel->getConnection() === $connection, $connection->getUsedChannels());

$pool->disconnect(connection: $connection);
var_dump($connection->isConnected(), $channel->isConnected(), $connection->getUsedChannels(), $connection->getHeartbeatInterval());
var_dump($other->isConnected());

echo 'after disconnect: ', $connection === $pool->connect($info) ? 'same' : 'other', PHP_EOL;

try {
    new Channel($connection);
} catch (AMQP\Exceptions\ConnectionException $e) {
    echo get_class($e), ': ', $e->getMessage(), PHP_EOL;
}

try {
    $pool->connect($info->port(1));
} catch (AMQP\Exceptions\ConnectionException $e) {
    echo get_class($e), ': ', $e->getMessage(), PHP_EOL;
}

try {
    new AMQP\Connection();
} catch (Error $e) {
    echo $e->getMessage(), PHP_EOL;
}

foreach ([$pool, $pool->connect($info)] as $object) {
    try {
        clone $object;
    } catch (Error $e) {
        echo $e->getMessage(), PHP_EOL;
    }
}
?>
--EXPECTF--
string(15) "AMQP\Connection"
bool(true)
bool(true)
same info: same
equal info: same
different info: other
other pool: other
int(10)
int(256)
bool(true)
bool(true)
int(1)
bool(false)
bool(false)
int(0)
int(10)
bool(true)
after disconnect: other
AMQP\Exceptions\ConnectionException: Could not create channel. No connection available.
AMQP\Exceptions\ConnectionException: Socket error: could not connect to host%s
Call to private AMQP\Connection::__construct() from global scope
Trying to clone an uncloneable object of class AMQP\ConnectionPool
Trying to clone an uncloneable object of class AMQP\Connection
