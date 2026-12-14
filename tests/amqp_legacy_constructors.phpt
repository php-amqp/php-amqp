--TEST--
Only the three legacy constructors emit E_DEPRECATED on literal and dynamic construction
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (!function_exists('proc_open')) print "skip proc_open() is not available";
?>
--FILE--
<?php
use AMQP\{Channel, ConnectionInfo, ConnectionPool, Exchange, Queue};

$broker = proc_open(
    [PHP_BINARY, '-n', __DIR__ . '/_fake_broker.php.inc', '1'],
    [1 => ['pipe', 'w']],
    $pipes
);
$pool = new ConnectionPool();
set_error_handler(static function (int $level, string $message): bool {
    echo $message, PHP_EOL;
    return true;
}, E_DEPRECATED);

echo "namespaced\n";
$connection = $pool->connect(ConnectionInfo::create(['host' => '127.0.0.1', 'port' => (int) fgets($pipes[1])]));
$channel = new Channel($connection);
new Queue($channel);
new Exchange($channel);

echo "literal\n";
new AMQPConnection();
new AMQPQueue($channel);
new AMQPExchange($channel);

echo "dynamic\n";
foreach (['AMQPConnection' => [], 'AMQPQueue' => [$channel], 'AMQPExchange' => [$channel]] as $class => $args) {
    new $class(...$args);
}

echo "inherited\n";
new class($channel) extends Queue {};
new class($channel) extends Exchange {};
new class($channel) extends AMQPQueue {};
new class($channel) extends AMQPExchange {};

restore_error_handler();
$pool->disconnect($connection);

// An exception from the handler must stop the constructor before it validates the port or the closed channel.
set_error_handler(static function (int $level, string $message): never {
    throw new ErrorException($message, 0, $level);
}, E_DEPRECATED);
foreach (['AMQPConnection' => [['port' => -1]], 'AMQPQueue' => [$channel], 'AMQPExchange' => [$channel]] as $class => $args) {
    try {
        new $class(...$args);
    } catch (ErrorException $e) {
        echo "stopped $class\n";
    }
}
restore_error_handler();
fclose($pipes[1]);
proc_close($broker);
?>
--EXPECT--
namespaced
literal
Class AMQPConnection is deprecated, use AMQP\ConnectionInfo and AMQP\ConnectionPool instead
Class AMQPQueue is deprecated, use AMQP\Queue instead
Class AMQPExchange is deprecated, use AMQP\Exchange instead
dynamic
Class AMQPConnection is deprecated, use AMQP\ConnectionInfo and AMQP\ConnectionPool instead
Class AMQPQueue is deprecated, use AMQP\Queue instead
Class AMQPExchange is deprecated, use AMQP\Exchange instead
inherited
Class AMQPQueue is deprecated, use AMQP\Queue instead
Class AMQPExchange is deprecated, use AMQP\Exchange instead
stopped AMQPConnection
stopped AMQPQueue
stopped AMQPExchange
