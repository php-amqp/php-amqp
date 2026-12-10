--TEST--
AMQPQueue - errors the broker answers delete, purge and bind with
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (!getenv("PHP_AMQP_HOST")) print "skip PHP_AMQP_HOST environment variable is not set";
?>
--FILE--
<?php
$cnn = new AMQPConnection();
$cnn->setHost(getenv('PHP_AMQP_HOST'));
$cnn->connect();

function show(callable $fn): void
{
    try {
        $fn();
        echo 'No error', PHP_EOL;
    } catch (AMQPException $e) {
        echo get_class($e), '(', $e->getCode(), '): ', preg_replace('/(queue|exchange)-\w+/', '$1', $e->getMessage()), PHP_EOL;
    }
}

function queue(AMQPConnection $cnn, ?string $name = null): AMQPQueue
{
    $q = new AMQPQueue(new AMQPChannel($cnn));
    $q->setName($name ?? 'queue-' . bin2hex(random_bytes(8)));
    return $q;
}

$q = queue($cnn);
$q->setFlags(AMQP_EXCLUSIVE);
$q->declareQueue();
$q->consume(null, AMQP_NOPARAM, 'consumer');
show(fn () => $q->delete(AMQP_IFUNUSED));

$q = queue($cnn);
show(fn () => $q->purge());

$q = queue($cnn);
$q->setFlags(AMQP_EXCLUSIVE);
$q->declareQueue();
show(fn () => $q->bind('exchange-' . bin2hex(random_bytes(8)), 'key'));

$q = queue($cnn);
$q->setFlags(AMQP_PASSIVE | AMQP_DURABLE | AMQP_EXCLUSIVE | AMQP_AUTODELETE);
var_dump($q->getFlags() === (AMQP_PASSIVE | AMQP_DURABLE | AMQP_EXCLUSIVE | AMQP_AUTODELETE));

try {
    $q->setArgument('x-unsupported', new stdClass());
} catch (AMQPException $e) {
    echo get_class($e), ': ', $e->getMessage(), PHP_EOL;
}
?>
--EXPECT--
AMQPQueueException(406): Server channel error: 406, message: PRECONDITION_FAILED - queue 'queue' in vhost '/' in use
AMQPQueueException(404): Server channel error: 404, message: NOT_FOUND - no queue 'queue' in vhost '/'
AMQPQueueException(404): Server channel error: 404, message: NOT_FOUND - no exchange 'exchange' in vhost '/'
bool(true)
AMQPQueueException: The value parameter must be of type bool, int, double, string, null, array, AMQPTimestamp, AMQPDecimal, or an implementation of AMQPValue.
