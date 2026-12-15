--TEST--
AMQPQueue::consume with AMQP\Flags\NonBlocking (non-blocking drain)
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (!getenv("PHP_AMQP_HOST")) print "skip PHP_AMQP_HOST environment variable is not set";
?>
--INI--
auto_prepend_file={PWD}/_legacy_connection.php.inc
--FILE--
<?php
$id = bin2hex(random_bytes(16));

$cnn = new AMQPConnection();
$cnn->setHost(getenv('PHP_AMQP_HOST'));
$cnn->connect();

$ch = new AMQP\Channel($cnn);

$ex = new AMQP\Exchange($ch);
$ex->setName('exchange-nb-' . $id);
$ex->setType(AMQP\ExchangeType::Direct);
$ex->declareExchange();

$q = new AMQP\Queue($ch);
$q->setName('queue-nb-' . $id);
$q->declareQueue();
$q->bind($ex->getName(), 'k');

// Subscribe once; no callback so this just sends basic.consume and returns.
$q->consume(null);

// 1) Empty queue: must return immediately without throwing, callback must not fire.
$got = 'sentinel';
$q->consume(function (AMQP\Envelope $envelope) use (&$got) {
    $got = $envelope->getBody();
    return false;
}, AMQP\Flags\JustConsume::Flag | AMQP\Flags\NonBlocking::Flag);
echo "empty: ", $got, PHP_EOL;

// 2) After publishing, the non-blocking drain delivers the message.
$ex->publish('hello', 'k');

// Give the broker a moment to push the frame to us before we drain.
$deadline = microtime(true) + 2.0;
do {
    $got = 'sentinel';
    $q->consume(function (AMQP\Envelope $envelope) use (&$got) {
        $got = $envelope->getBody();
        return false;
    }, AMQP\Flags\JustConsume::Flag | AMQP\Flags\NonBlocking::Flag | AMQP\Flags\AutoAck::Flag);
    if ($got !== 'sentinel') {
        break;
    }
    usleep(50000);
} while (microtime(true) < $deadline);
echo "drained: ", $got, PHP_EOL;

// 3) Without AMQP\Flags\NonBlocking::Flag, the existing timeout-exception behaviour is preserved.
$cnn2 = new AMQPConnection(['read_timeout' => 0.5]);
$cnn2->setHost(getenv('PHP_AMQP_HOST'));
$cnn2->connect();
$ch2 = new AMQP\Channel($cnn2);
$q2 = new AMQP\Queue($ch2);
$q2->setFlags(AMQP\Flags\Exclusive::Flag);
$q2->declareQueue();
try {
    $q2->consume(function () { return false; });
    echo "no-exception", PHP_EOL;
} catch (AMQP\Exceptions\QueueException $e) {
    echo "blocking-throws: ", $e->getMessage(), PHP_EOL;
}

$q->delete();
$ex->delete();
$q2->delete();
$cnn->disconnect();
$cnn2->disconnect();
?>
--EXPECT--
empty: sentinel
drained: hello
blocking-throws: Consumer timeout exceed
