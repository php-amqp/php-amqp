--TEST--
A lost socket during implicit channel close invalidates the transport and its other channels
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (!function_exists('proc_open')) print "skip proc_open() is not available";
?>
--FILE--
<?php
use AMQP\{Channel, ConnectionInfo, ConnectionPool};
use AMQP\Exceptions\ConnectionException;

foreach (['channel', 'pool'] as $first) {
    $broker = proc_open(
        [PHP_BINARY, '-n', __DIR__ . '/_fake_broker.php.inc', 'drop-on-close', '2'],
        [1 => ['pipe', 'w']],
        $pipes
    );
    $info = ConnectionInfo::create([
        'host' => '127.0.0.1',
        'port' => (int) fgets($pipes[1]),
        'persistent' => true,
        'connectTimeout' => 2,
        'rpcTimeout' => 2,
    ]);
    $pool = new ConnectionPool();
    $connection = $pool->connect($info);
    $channel = new Channel($connection);
    $sibling = new Channel($connection);

    echo "closing $first first\n";
    if ($first === 'channel') {
        unset($channel);
    } else {
        $pool->disconnect($connection);
    }
    fclose($pipes[1]);
    proc_close($broker);
    var_dump($connection->isConnected(), $sibling->isConnected());
    try {
        $pool->connect($info);
        echo "reused failed transport\n";
    } catch (ConnectionException $e) {
        echo "broker unavailable\n";
    }
    $pool->disconnect($connection);
    $sibling->close();
}
?>
--EXPECT--
closing channel first
bool(false)
bool(false)
broker unavailable
closing pool first
bool(false)
bool(false)
broker unavailable
