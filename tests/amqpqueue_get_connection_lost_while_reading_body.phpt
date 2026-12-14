--TEST--
AMQPQueue::get() does not double free when the connection is lost while reading the message body
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (!getenv("PHP_AMQP_HOST")) print "skip PHP_AMQP_HOST environment variable is not set";
elseif (!function_exists('proc_open')) print "skip proc_open() is not available";
?>
--INI--
auto_prepend_file={PWD}/_legacy_connection.php.inc
--FILE--
<?php
// A proxy that forwards AMQP traffic to the broker and drops the connection right after
// the first content header frame, so the message body is never delivered.
$proxySource = <<<'PHP'
<?php
[, $upstreamHost] = $argv;
$server = stream_socket_server('tcp://127.0.0.1:0');
echo stream_socket_get_name($server, false), "\n";
$client = stream_socket_accept($server, 10);
$upstream = stream_socket_client("tcp://{$upstreamHost}:5672");
$buffer = '';
while (true) {
    $read = [$client, $upstream];
    $write = $except = null;
    stream_select($read, $write, $except, 10);
    foreach ($read as $socket) {
        $data = fread($socket, 65536);
        if ($data === '' || $data === false) {
            exit;
        }
        if ($socket === $client) {
            fwrite($upstream, $data);
            continue;
        }
        $buffer .= $data;
        // Forward complete frames: type (1), channel (2), size (4), payload, frame end (1)
        while (strlen($buffer) >= 7) {
            $size = unpack('N', substr($buffer, 3, 4))[1];
            if (strlen($buffer) < 8 + $size) {
                break;
            }
            $frame = substr($buffer, 0, 8 + $size);
            $buffer = substr($buffer, 8 + $size);
            fwrite($client, $frame);
            if (ord($frame[0]) === 2) {
                exit;
            }
        }
    }
}
PHP;

$proxyFile = tempnam(sys_get_temp_dir(), 'amqp-proxy');
file_put_contents($proxyFile, $proxySource);
$proxy = proc_open([PHP_BINARY, '-n', $proxyFile, getenv('PHP_AMQP_HOST')], [1 => ['pipe', 'w']], $pipes);
[$proxyHost, $proxyPort] = explode(':', trim(fgets($pipes[1])));

$queueName = 'test.queue.' . bin2hex(random_bytes(32));

$cnn = new AMQPConnection();
$cnn->setHost(getenv('PHP_AMQP_HOST'));
$cnn->connect();
$ch = new AMQP\Channel($cnn);
$q = new AMQP\Queue($ch);
$q->setName($queueName);
$q->declareQueue();
(new AMQP\Exchange($ch))->publish(str_repeat('x', 1024), $queueName);

$proxiedCnn = new AMQPConnection(['host' => $proxyHost, 'port' => (int) $proxyPort]);
$proxiedCnn->connect();
$proxiedQ = new AMQP\Queue(new AMQP\Channel($proxiedCnn));
$proxiedQ->setName($queueName);

try {
    $proxiedQ->get();
} catch (AMQP\Exceptions\Exception $e) {
    echo get_class($e), "\n";
}
var_dump($proxiedCnn->isConnected());

$q->delete();
proc_close($proxy);
unlink($proxyFile);
?>
==DONE==
--EXPECT--
AMQP\Exceptions\ConnectionException
bool(false)
==DONE==
