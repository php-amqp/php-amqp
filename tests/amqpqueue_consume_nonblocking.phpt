--TEST--
AMQPQueue::consume with AMQP\ConsumeFlags::NB_CONSUME
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (!getenv("PHP_AMQP_HOST")) print "skip PHP_AMQP_HOST environment variable is not set";
?>
--FILE--
<?php
function drain(AMQP\Queue $queue, int $flags, bool $stopAfterFirst = false): array {
    $bodies = [];
    $queue->consume(
        function (AMQP\Envelope $envelope) use (&$bodies, $stopAfterFirst) {
            $bodies[] = $envelope->getBody();
            return !$stopAfterFirst;
        },
        $flags
    );
    return $bodies;
}

function drainUntil(AMQP\Queue $queue, int $flags, int $count): array {
    $bodies = [];
    $deadline = microtime(true) + 5;
    while (count($bodies) < $count && microtime(true) < $deadline) {
        $bodies = array_merge($bodies, drain($queue, $flags));
        usleep(10000);
    }
    return $bodies;
}

// A read timeout must not delay non-blocking consumption
$cnn = new AMQPConnection(['read_timeout' => 5]);
$cnn->setHost(getenv('PHP_AMQP_HOST'));
$cnn->connect();
$ch = new AMQP\Channel($cnn);
$ex = new AMQP\Exchange($ch);

$q = new AMQP\Queue($ch);
$q->setName('queue-' . bin2hex(random_bytes(32)));
$q->setFlags(AMQP\QueueFlags::AUTODELETE);
$q->declareQueue();

echo 'constant: ', AMQP\ConsumeFlags::NB_CONSUME, PHP_EOL;

// Subscribes and returns immediately on an empty queue
$start = microtime(true);
var_dump(drain($q, AMQP\ConsumeFlags::AUTOACK | AMQP\ConsumeFlags::NB_CONSUME));
echo 'returned immediately: ', (microtime(true) - $start) < 1 ? 'yes' : 'no', PHP_EOL;

// Drains all pending deliveries in one call
$ex->publish('one', $q->getName());
$ex->publish('two', $q->getName());
$ex->publish('three', $q->getName());
var_dump(drainUntil($q, AMQP\ConsumeFlags::JUST_CONSUME | AMQP\ConsumeFlags::NB_CONSUME, 3));

// Stops when the callback returns false and leaves the remaining deliveries for the next call
$ex->publish('four', $q->getName());
$ex->publish('five', $q->getName());
$deadline = microtime(true) + 5;
$first = [];
while (!$first && microtime(true) < $deadline) {
    $first = drain($q, AMQP\ConsumeFlags::JUST_CONSUME | AMQP\ConsumeFlags::NB_CONSUME, true);
    usleep(10000);
}
var_dump($first);
var_dump(drainUntil($q, AMQP\ConsumeFlags::JUST_CONSUME | AMQP\ConsumeFlags::NB_CONSUME, 1));

// Without AMQP\ConsumeFlags::NB_CONSUME the read timeout still throws
$cnn->setReadTimeout(.1);
try {
    drain($q, AMQP\ConsumeFlags::JUST_CONSUME);
} catch (AMQP\QueueException $e) {
    echo get_class($e), ': ', $e->getMessage(), PHP_EOL;
}

echo 'connected: ', $cnn->isConnected() ? 'yes' : 'no', PHP_EOL;
?>
--EXPECT--
constant: 32768
array(0) {
}
returned immediately: yes
array(3) {
  [0]=>
  string(3) "one"
  [1]=>
  string(3) "two"
  [2]=>
  string(5) "three"
}
array(1) {
  [0]=>
  string(4) "four"
}
array(1) {
  [0]=>
  string(4) "five"
}
AMQP\QueueException: Consumer timeout exceed
connected: yes
