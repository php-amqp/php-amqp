--TEST--
A fork during confirm replay stops the child before the next queued callback
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (!function_exists('proc_open')) print "skip proc_open() is not available";
elseif (!function_exists('pcntl_fork')) print "skip pcntl is not available";
?>
--FILE--
<?php
use AMQP\{Channel, ConnectionInfo, ConnectionPool, Queue};
use AMQP\Exceptions\ConnectionException;

$broker = proc_open(
    [PHP_BINARY, '-n', __DIR__ . '/_fake_broker.php.inc', 'mixed-frames', '2'],
    [1 => ['pipe', 'w']],
    $pipes
);
$pool = new ConnectionPool();
$connection = $pool->connect(ConnectionInfo::create([
    'host' => '127.0.0.1',
    'port' => (int) fgets($pipes[1]),
    'readTimeout' => 5,
]));
$consumer = new Channel($connection);
$publisher = new Channel($connection);
$consumer->setReturnCallback(fn() => false);
$consumer->setConfirmCallback(fn() => false);
$publisher->setReturnCallback(fn() => false);
$queue = new Queue($consumer);
$queue->setName('test');
$queue->consume(fn() => false);

// The delivery was preceded by three confirms for the publisher.
$pid = null;
$confirm = function (int $tag) use (&$pid) {
    echo "confirm $tag\n";
    if ($tag === 1) {
        $pid = pcntl_fork();
        if ($pid > 0) {
            pcntl_waitpid($pid, $status);
            echo 'child status ', pcntl_wexitstatus($status), PHP_EOL;
        }
    }
    return $tag < 3;
};
$publisher->setConfirmCallback($confirm, $confirm);
try {
    $publisher->waitForConfirm(2);
} catch (ConnectionException $e) {
    if ($pid !== 0) {
        throw $e;
    }
    echo "child stopped\n";
    exit(0);
}
if ($pid === 0) {
    exit(1);
}
var_dump($publisher->isConnected());
$pool->disconnect($connection);
fclose($pipes[1]);
proc_close($broker);
?>
--EXPECT--
confirm 1
child stopped
child status 0
confirm 2
confirm 3
bool(true)
