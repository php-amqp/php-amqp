--TEST--
Channel waits and consumption dispatch returns immediately and leave sibling confirms in order
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (!function_exists('proc_open')) print "skip proc_open() is not available";
?>
--FILE--
<?php
use AMQP\{Channel, ConnectionInfo, ConnectionPool, Envelope, Queue};
use AMQP\Flags\JustConsume;

$broker = proc_open(
    [PHP_BINARY, '-n', __DIR__ . '/_fake_broker.php.inc', 'mixed-frames', '2'],
    [1 => ['pipe', 'w']],
    $pipes
);
$port = (int) fgets($pipes[1]);
$pool = new ConnectionPool();
$connection = $pool->connect(ConnectionInfo::create(['host' => '127.0.0.1', 'port' => $port, 'readTimeout' => 5]));
$waiter = new Channel($connection);
$publisher = new Channel($connection);
$queue = new Queue($waiter);
$queue->setName('test');

foreach (['waiter' => $waiter, 'publisher' => $publisher] as $name => $channel) {
    $channel->setReturnCallback(function ($code, $text, $exchange, $key, $properties, $body) use ($name) {
        echo "$name return $body\n";
        return false;
    });
    $channel->setConfirmCallback(
        function ($tag, $multiple) use ($name) {
            echo "$name ack $tag", $multiple ? ' multiple' : '', PHP_EOL;
            return false;
        },
        function ($tag, $multiple, $requeue) use ($name) {
            echo "$name nack $tag", $requeue ? ' requeue' : '', PHP_EOL;
            return true;
        }
    );
}

$queue->consume();
$waiter->waitForBasicReturn(2);
$waiter->waitForConfirm(2);
$queue->consume(function (Envelope $message) {
    echo 'delivery ', $message->getBody(), PHP_EOL;
    return false;
}, JustConsume::Flag);

echo "first wait\n";
$publisher->waitForConfirm(2);
echo "second wait\n";
$publisher->waitForConfirm(2);

$pool->disconnect($connection);
fclose($pipes[1]);
proc_close($broker);
?>
--EXPECT--
publisher return during wait
waiter return local
waiter ack 1
publisher return during consume
delivery payload
first wait
publisher ack 1
second wait
publisher nack 2 requeue
publisher ack 3 multiple
