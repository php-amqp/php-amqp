--TEST--
AMQP\ConnectionPool returns a connection with adjusted timeouts for its adjusted connection info
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (!getenv("PHP_AMQP_HOST")) print "skip PHP_AMQP_HOST environment variable is not set";
?>
--FILE--
<?php
use AMQP\ConnectionInfo;
use AMQP\ConnectionPool;

$pool = new ConnectionPool();
$info = ConnectionInfo::create(['host' => getenv('PHP_AMQP_HOST'), 'readTimeout' => 1]);
$connection = $pool->connect($info);

$channel = new AMQP\Channel($connection);
$queue = new AMQP\Queue($channel);
$queue->setFlags(AMQP\Flags\Exclusive::Flag);
$queue->declareQueue();
$queue->consume(null, AMQP\Flags\None::Flag, 'adjusted');

echo 'read timeout', PHP_EOL;
$connection->adjustReadTimeout(10);
$adjusted = $info->readTimeout(10);
echo $connection === $pool->connect($adjusted) ? 'same' : 'other', PHP_EOL;
var_dump($connection->getUsedChannels(), array_keys($channel->getConsumers()));
$original = $pool->connect($info);
echo $connection === $original ? 'same' : 'other', PHP_EOL;
var_dump($original->getConnectionInfo()->readTimeout);

echo 'write timeout', PHP_EOL;
$connection->adjustWriteTimeout(5);
echo $connection === $pool->connect($adjusted) ? 'same' : 'other', PHP_EOL;
$adjusted = $adjusted->writeTimeout(5);
echo $connection === $pool->connect($adjusted) ? 'same' : 'other', PHP_EOL;

echo 'rpc timeout', PHP_EOL;
$connection->adjustRpcTimeout(7);
echo $connection === $pool->connect($adjusted) ? 'same' : 'other', PHP_EOL;
$adjusted = $adjusted->rpcTimeout(7);
echo $connection === $pool->connect($adjusted) ? 'same' : 'other', PHP_EOL;

echo 'no-op', PHP_EOL;
$connection->adjustReadTimeout(10);
echo $connection === $pool->connect($adjusted) ? 'same' : 'other', PHP_EOL;

echo 'collision', PHP_EOL;
// $original already is the connection for $info
$other = $pool->connect($info->readTimeout(2));
try {
    $other->adjustReadTimeout(1);
} catch (AMQP\Exceptions\ConnectionException $e) {
    echo $e->getMessage(), PHP_EOL;
}
var_dump($other->getConnectionInfo()->readTimeout, $other->isConnected());
echo $other === $pool->connect($info->readTimeout(2)) ? 'same' : 'other', PHP_EOL;
echo $original === $pool->connect($info) ? 'same' : 'other', PHP_EOL;

echo 'disconnected', PHP_EOL;
// A connection disconnected from the pool no longer occupies its info
$pool->disconnect($original);
$other->adjustReadTimeout(1);
echo $other === $pool->connect($info) ? 'same' : 'other', PHP_EOL;
echo $other === $pool->connect($info->readTimeout(2)) ? 'same' : 'other', PHP_EOL;

echo 'released pool', PHP_EOL;
// A connection outliving its pool still adjusts its timeouts
unset($pool, $original);
$connection->adjustReadTimeout(3);
var_dump($connection->getConnectionInfo()->readTimeout, array_keys($channel->getConsumers()));
?>
--EXPECT--
read timeout
same
int(1)
array(1) {
  [0]=>
  string(8) "adjusted"
}
other
float(1)
write timeout
other
same
rpc timeout
other
same
no-op
same
collision
Could not adjust read timeout. The pool already holds another connection for the adjusted connection info.
float(2)
bool(true)
same
same
disconnected
same
other
released pool
float(3)
array(1) {
  [0]=>
  string(8) "adjusted"
}
