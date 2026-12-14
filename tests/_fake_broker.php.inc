<?php
/**
 * Minimal AMQP 0-9-1 broker that negotiates channel-max = 1 and answers a Basic.Consume with a Basic.Deliver on the
 * frame channel given as first argument. Pass "close-on-login" to drop the socket during the handshake.
 * Pass "drop-on-close" to drop the transport during the first Channel.Close.
 * Pass "mixed-frames" with channel-max = 2 to interleave publisher frames before the delivery on channel 1.
 * Prints the port it listens on to STDOUT.
 *
 * Optional arguments: the channel-max to negotiate, and a comma-separated list of channel ids whose Channel.Close is
 * answered with a Channel.Close from the broker instead of a Channel.Close-Ok, so the client never sees its close
 * confirmed.
 */

$deliverChannel = (int) $argv[1];
$channelMax = (int) ($argv[2] ?? 1);
$crossedCloses = isset($argv[3]) ? array_map('intval', explode(',', $argv[3])) : [];

$server = stream_socket_server('tcp://127.0.0.1:0', $errno, $errstr);
if (!$server) {
    fwrite(STDERR, "Cannot listen: $errstr\n");
    exit(1);
}

$name = stream_socket_get_name($server, false);
echo substr($name, strrpos($name, ':') + 1), PHP_EOL;
fflush(STDOUT);

$client = stream_socket_accept($server, 10);
if (!$client) {
    exit(1);
}

function read_exactly($client, int $length): string
{
    $data = '';
    while (strlen($data) < $length) {
        $chunk = fread($client, $length - strlen($data));
        if ($chunk === false || $chunk === '') {
            exit(0);
        }
        $data .= $chunk;
    }

    return $data;
}

function shortstr(string $value): string
{
    return chr(strlen($value)) . $value;
}

function longstr(string $value): string
{
    return pack('N', strlen($value)) . $value;
}

function frame($client, int $type, int $channel, string $payload): void
{
    fwrite($client, pack('CnN', $type, $channel, strlen($payload)) . $payload . "\xCE");
}

function method($client, int $channel, int $class, int $method, string $args = ''): void
{
    frame($client, 1, $channel, pack('nn', $class, $method) . $args);
}

function basic_return($client, int $channel, string $body): void
{
    method($client, $channel, 60, 50, pack('n', 312) . shortstr('NO_ROUTE') . shortstr('') . shortstr('key'));
    frame($client, 2, $channel, pack('nnNNn', 60, 0, 0, strlen($body), 0));
    frame($client, 3, $channel, $body);
}

read_exactly($client, 8);

// Connection.Start: version 0-9, empty server properties, PLAIN mechanism, en_US locale
method($client, 0, 10, 10, "\x00\x09" . pack('N', 0) . longstr('PLAIN') . longstr('en_US'));

while (true) {
    $header = unpack('Ctype/nchannel/Nsize', read_exactly($client, 7));
    $payload = read_exactly($client, $header['size']);
    read_exactly($client, 1);

    if ($header['type'] !== 1) {
        continue;
    }

    $ids = unpack('nclass/nmethod', $payload);
    $channel = $header['channel'];

    switch ([$ids['class'], $ids['method']]) {
        case [10, 11]: // Connection.Start-Ok -> Connection.Tune with the channel-max, no heartbeat
            if ($argv[1] === 'close-on-login') {
                exit(0);
            }
            method($client, 0, 10, 30, pack('nNn', $channelMax, 131072, 0));
            break;
        case [10, 40]: // Connection.Open
            method($client, 0, 10, 41, shortstr(''));
            break;
        case [10, 50]: // Connection.Close
            method($client, 0, 10, 51);
            exit(0);
        case [20, 10]: // Channel.Open
            method($client, $channel, 20, 11, longstr(''));
            break;
        case [20, 40]: // Channel.Close
            if ($argv[1] === 'drop-on-close') {
                exit(0);
            }
            if (in_array($channel, $crossedCloses, true)) {
                method($client, $channel, 20, 40, pack('n', 406) . shortstr('PRECONDITION_FAILED - crossed close') . pack('nn', 0, 0));
            } else {
                method($client, $channel, 20, 41);
            }
            break;
        case [60, 10]: // Basic.Qos
            method($client, $channel, 60, 11);
            break;
        case [60, 20]: // Basic.Consume
            $consumerTag = 'ctag-fake';
            method($client, $channel, 60, 21, shortstr($consumerTag));

            if ($argv[1] === 'mixed-frames') {
                $deliverChannel = 1;
                method($client, 2, 60, 80, pack('NNC', 0, 1, 0)); // Basic.Ack
                basic_return($client, 2, 'during wait');
                basic_return($client, 1, 'local');
                method($client, 2, 60, 120, pack('NNC', 0, 2, 2)); // Basic.Nack, requeue
                method($client, 1, 60, 80, pack('NNC', 0, 1, 0));
                method($client, 2, 60, 80, pack('NNC', 0, 3, 1)); // Basic.Ack, multiple
                basic_return($client, 2, 'during consume');
            }

            $body = 'payload';
            method(
                $client,
                $deliverChannel,
                60,
                60,
                // 64-bit fields as two 32-bit halves, pack('J') is not available on 32-bit PHP
                shortstr($consumerTag) . pack('NN', 0, 1) . "\x00" . shortstr('') . shortstr('routing-key')
            );
            frame($client, 2, $deliverChannel, pack('nnNNn', 60, 0, 0, strlen($body), 0));
            frame($client, 3, $deliverChannel, $body);
            break;
    }
}
