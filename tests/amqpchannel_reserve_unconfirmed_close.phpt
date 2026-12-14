--TEST--
AMQP\Channel - a channel id whose close the broker never confirmed is not handed out again
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
?>
--INI--
auto_prepend_file={PWD}/_legacy_connection.php.inc
--FILE--
<?php
// The broker negotiates channel-max = 3 and answers Channel.Close for channel 1 with its own Channel.Close
$broker = proc_open(
    [PHP_BINARY, '-n', __DIR__ . '/_fake_broker.php.inc', '1', '3', '1'],
    [1 => ['pipe', 'w']],
    $pipes
);
$port = (int) fgets($pipes[1]);

$cnn = new AMQPConnection(['host' => '127.0.0.1', 'port' => $port, 'read_timeout' => 5, 'write_timeout' => 5]);
$cnn->connect();

$first = new AMQP\Channel($cnn);
$second = new AMQP\Channel($cnn);
echo "open: ", $first->getChannelId(), ' ', $second->getChannelId(), PHP_EOL;

echo "destroy channel 1, its close is not confirmed\n";
$first = null;
var_dump($cnn->isConnected(), $cnn->getUsedChannels());

$third = new AMQP\Channel($cnn);
echo "next free id: ", $third->getChannelId(), PHP_EOL;

echo "destroy channel 2, its close is confirmed\n";
$second = null;
var_dump($cnn->getUsedChannels());

// The allocator wraps around past channel 3 and must skip the reserved channel 1
$fourth = new AMQP\Channel($cnn);
echo "after wrapping around: ", $fourth->getChannelId(), PHP_EOL;
var_dump($cnn->getUsedChannels());

echo "all usable ids taken\n";
try {
    new AMQP\Channel($cnn);
} catch (AMQP\Exceptions\ChannelException $e) {
    echo get_class($e), ': ', $e->getMessage(), PHP_EOL;
}

echo "a confirmed close frees its id again\n";
$fourth = null;
$fifth = new AMQP\Channel($cnn);
echo "reused: ", $fifth->getChannelId(), PHP_EOL;
var_dump($third->isConnected(), $fifth->isConnected(), $cnn->isConnected());

$third = $fifth = null;
$cnn->disconnect();
fclose($pipes[1]);
proc_close($broker);

echo "with channel-max = 1, an explicit close() that is not confirmed\n";
$broker = proc_open(
    [PHP_BINARY, '-n', __DIR__ . '/_fake_broker.php.inc', '1', '1', '1'],
    [1 => ['pipe', 'w']],
    $pipes
);
$port = (int) fgets($pipes[1]);
$cnn = new AMQPConnection(['host' => '127.0.0.1', 'port' => $port, 'read_timeout' => 5, 'write_timeout' => 5]);
$cnn->connect();
$ch = new AMQP\Channel($cnn);
echo "open: ", $ch->getChannelId(), PHP_EOL;
try {
    $ch->close();
} catch (AMQP\Exceptions\ChannelException $e) {
    echo get_class($e), ': ', $e->getMessage(), PHP_EOL;
}
var_dump($ch->isConnected());
echo "the only id is reserved\n";
try {
    new AMQP\Channel($cnn);
} catch (AMQP\Exceptions\ChannelException $e) {
    echo get_class($e), ': ', $e->getMessage(), PHP_EOL;
}
var_dump($cnn->isConnected(), $cnn->getUsedChannels());
$cnn->disconnect();
fclose($pipes[1]);
proc_close($broker);
?>
==DONE==
--EXPECT--
open: 1 2
destroy channel 1, its close is not confirmed
bool(true)
int(2)
next free id: 3
destroy channel 2, its close is confirmed
int(2)
after wrapping around: 2
int(3)
all usable ids taken
AMQP\Exceptions\ChannelException: Could not create channel. Connection has no open channel slots remaining.
a confirmed close frees its id again
reused: 2
bool(true)
bool(true)
bool(true)
with channel-max = 1, an explicit close() that is not confirmed
open: 1
AMQP\Exceptions\ChannelException: Server channel error: 406, message: PRECONDITION_FAILED - crossed close
bool(false)
the only id is reserved
AMQP\Exceptions\ChannelException: Could not create channel. Connection has no open channel slots remaining.
bool(true)
int(1)
==DONE==
