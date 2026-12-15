--TEST--
AMQPQueue::consume() rejects deliveries on a channel id outside of the negotiated range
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
// A proxy that forwards AMQP traffic to the broker and moves message deliveries (basic.deliver
// and the following content frames) to a channel id the client never opened.
$proxySource = <<<'PHP'
<?php
[, $upstreamHost, $targetChannel] = $argv;
$server = stream_socket_server('tcp://127.0.0.1:0');
echo stream_socket_get_name($server, false), "\n";
$client = stream_socket_accept($server, 10);
$upstream = stream_socket_client("tcp://{$upstreamHost}:5672");
$buffer = '';
$rewrite = false;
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
            $type = ord($frame[0]);
            // basic.deliver is class 60, method 60
            if ($type === 1 && substr($frame, 7, 4) === pack('nn', 60, 60)) {
                $rewrite = true;
            }
            if ($rewrite && $type !== 8) {
                $frame = $frame[0] . pack('n', (int) $targetChannel) . substr($frame, 3);
            }
            fwrite($client, $frame);
        }
    }
}
PHP;

$proxyFile = tempnam(sys_get_temp_dir(), 'amqp-proxy');
file_put_contents($proxyFile, $proxySource);
$proxy = proc_open([PHP_BINARY, '-n', $proxyFile, getenv('PHP_AMQP_HOST'), 5], [1 => ['pipe', 'w']], $pipes);
[$proxyHost, $proxyPort] = explode(':', trim(fgets($pipes[1])));

$cnn = new AMQPConnection(['host' => $proxyHost, 'port' => (int) $proxyPort, 'channel_max' => 1]);
$cnn->connect();
$ch = new AMQP\Channel($cnn);

$q = new AMQP\Queue($ch);
$q->setName('test.queue.' . bin2hex(random_bytes(32)));
$q->setFlags(AMQP\Flags\AutoDelete::Flag);
$q->declareQueue();
(new AMQP\Exchange($ch))->publish('message', $q->getName());

// librabbitmq >= 0.18 already rejects deliveries on channel ids above channel-max itself
try {
    $q->consume(function () {
        echo "callback must not be called\n";
        return false;
    });
} catch (AMQP\Exceptions\Exception $e) {
    echo get_class($e), ": ", $e->getMessage(), "\n";
}

proc_terminate($proxy);
proc_close($proxy);
unlink($proxyFile);
?>
==DONE==
--EXPECTREGEX--
(AMQP\\Exceptions\\QueueException: Received delivery on invalid channel 5|AMQP\\Exceptions\\Exception: invalid AMQP data)
==DONE==
