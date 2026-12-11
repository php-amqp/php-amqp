--TEST--
AMQP\Connection adjusts timeouts of the open connection and reflects them in its connection info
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
$info = ConnectionInfo::create(['host' => getenv('PHP_AMQP_HOST')]);
$connection = $pool->connect($info);

$connection->adjustReadTimeout(0.5);
$connection->adjustWriteTimeout(2);
$connection->adjustRpcTimeout(3.5);

$adjusted = $connection->getConnectionInfo();
var_dump($adjusted->readTimeout, $adjusted->writeTimeout, $adjusted->rpcTimeout, $info->readTimeout);

// The read timeout applies to consuming
$channel = new AMQP\Channel($connection);
$queue = new AMQP\Queue($channel);
$queue->setFlags(AMQP\Flags\Exclusive::Flag);
$queue->declareQueue();

$start = microtime(true);
try {
    $queue->consume(static fn () => false);
} catch (AMQP\Exceptions\QueueException $e) {
    echo get_class($e), ': ', $e->getMessage(), PHP_EOL;
}
$elapsed = microtime(true) - $start;
echo $elapsed >= 0.4 && $elapsed < 3 ? 'timed out after read timeout' : 'unexpected: ' . $elapsed, PHP_EOL;

// The pool returns the connection for its adjusted info, and another one for the info it was opened with
echo $connection === $pool->connect($adjusted) ? 'same' : 'other', PHP_EOL;
$original = $pool->connect($info);
echo $connection === $original ? 'same' : 'other', PHP_EOL;
var_dump($original->getConnectionInfo()->readTimeout);

try {
    $connection->adjustReadTimeout(-1);
} catch (ValueError $e) {
    echo $e->getMessage(), PHP_EOL;
}

$pool->disconnect($connection);

try {
    $connection->adjustReadTimeout(1);
} catch (AMQP\Exceptions\ConnectionException $e) {
    echo $e->getMessage(), PHP_EOL;
}
?>
--EXPECT--
float(0.5)
float(2)
float(3.5)
float(0)
AMQP\Exceptions\QueueException: Consumer timeout exceed
timed out after read timeout
same
other
float(0)
AMQP\Connection::adjustReadTimeout(): Argument #1 ($timeout) must be greater than or equal to 0
Could not adjust read timeout. No connection available.
