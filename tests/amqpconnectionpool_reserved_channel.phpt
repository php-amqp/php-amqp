--TEST--
A persistent transport keeps unconfirmed channel ids reserved across checkouts
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (!function_exists('proc_open')) print "skip proc_open() is not available";
?>
--FILE--
<?php
use AMQP\{Channel, ConnectionInfo, ConnectionPool};
use AMQP\Exceptions\{ChannelException, ConnectionException};

$broker = proc_open(
    [PHP_BINARY, '-n', __DIR__ . '/_fake_broker.php.inc', '1', '2', '1'],
    [1 => ['pipe', 'w']],
    $pipes
);
$info = ConnectionInfo::create([
    'host' => '127.0.0.1',
    'port' => (int) fgets($pipes[1]),
    'persistent' => true,
    'readTimeout' => 5,
    'rpcTimeout' => 5,
]);
$pool = new ConnectionPool();
$connection = $pool->connect($info);
$first = new Channel($connection);
try {
    $first->close();
} catch (ChannelException $e) {
    echo 'crossed close ', $e->getCode(), PHP_EOL;
}
$first->close();
var_dump($first->isConnected(), $connection->getUsedChannels());
unset($first, $connection, $pool);

$pool = new ConnectionPool();
$connection = $pool->connect($info);
$second = new Channel($connection);
var_dump($second->getChannelId(), $connection->getUsedChannels());
$second->close();
$second->close();
var_dump($connection->getUsedChannels());
$last = new Channel($connection);
$pool->disconnect($connection);
$pool->disconnect($connection);
$last->close();
var_dump($connection->isConnected(), $last->isConnected());
try {
    new Channel($connection);
} catch (ConnectionException $e) {
    echo $e->getMessage(), PHP_EOL;
}
fclose($pipes[1]);
proc_close($broker);
?>
--EXPECT--
crossed close 406
bool(false)
int(1)
int(2)
int(2)
int(1)
bool(false)
bool(false)
Could not create channel. No connection available.
