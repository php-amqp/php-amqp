--TEST--
AMQP\ConnectionPool refuses to disconnect another pool's connection after a timeout change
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
use AMQP\Exceptions\ConnectionException;

foreach ([false, true] as $persistent) {
    echo $persistent ? 'persistent' : 'transient', PHP_EOL;
    $owner = new ConnectionPool();
    $other = new ConnectionPool();
    $info = ConnectionInfo::create(['host' => getenv('PHP_AMQP_HOST'), 'persistent' => $persistent]);
    $connection = $owner->connect($info);
    $channel = new Channel($connection);
    $connection->adjustReadTimeout(5);
    $adjusted = $info->readTimeout(5);

    // Transient connections can share a key across pools. Persistent ones need distinct keys.
    $otherInfo = $persistent ? $adjusted->connectionName('other') : $adjusted;
    $otherConnection = $other->connect($otherInfo);

    try {
        $other->disconnect($connection);
    } catch (ConnectionException $e) {
        echo $e->getMessage(), PHP_EOL;
    }

    var_dump($owner->connect($adjusted) === $connection, $other->connect($otherInfo) === $otherConnection);
    $channel->qos(0, 1);

    $owner->disconnect($connection);
    var_dump($connection->isConnected(), $channel->isConnected());
    $other->disconnect($otherConnection);
}

echo 'released pool', PHP_EOL;
$info = ConnectionInfo::create(['host' => getenv('PHP_AMQP_HOST')]);
$released = (new ConnectionPool())->connect($info);
$pool = new ConnectionPool();
$current = $pool->connect($info);
$pool->disconnect($released);
$pool->disconnect($released);
var_dump($released->isConnected(), $pool->connect($info) === $current);
?>
--EXPECT--
transient
Could not disconnect. The connection belongs to another pool.
bool(true)
bool(true)
bool(false)
bool(false)
persistent
Could not disconnect. The connection belongs to another pool.
bool(true)
bool(true)
bool(false)
bool(false)
released pool
bool(false)
bool(true)
