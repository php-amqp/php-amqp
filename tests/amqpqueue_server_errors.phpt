--TEST--
AMQPQueue - errors the broker answers delete, purge and bind with
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (!getenv("PHP_AMQP_HOST")) print "skip PHP_AMQP_HOST environment variable is not set";
?>
--INI--
auto_prepend_file={PWD}/_legacy_connection.php.inc
--FILE--
<?php
$cnn = new AMQPConnection();
$cnn->setHost(getenv('PHP_AMQP_HOST'));
$cnn->connect();

// Names end in this run's id, which show() removes from messages
$id = bin2hex(random_bytes(8));

function show(callable $fn): void
{
    global $id;

    try {
        $fn();
        echo 'No error', PHP_EOL;
    } catch (AMQP\Exceptions\Exception $e) {
        echo get_class($e), '(', $e->getCode(), '): ', str_replace('-' . $id, '', $e->getMessage()), PHP_EOL;
    }
}

function queue(AMQPConnection $cnn): AMQP\Queue
{
    global $id;
    static $count = 0;
    $q = new AMQP\Queue(new AMQP\Channel($cnn));
    $q->setName('queue' . ++$count . '-' . $id);
    return $q;
}

$q = queue($cnn);
$q->setFlags(AMQP\Flags\Exclusive::Flag);
$q->declareQueue();
$q->consume(null, AMQP\Flags\None::Flag, 'consumer');
show(fn () => $q->delete(AMQP\Flags\IfUnused::Flag));

$q = queue($cnn);
show(fn () => $q->purge());

$q = queue($cnn);
$q->setFlags(AMQP\Flags\Exclusive::Flag);
$q->declareQueue();
show(fn () => $q->bind('exchange-' . $id, 'key'));

$q = queue($cnn);
$flags = AMQP\Flags\Passive::Flag | AMQP\Flags\Durable::Flag | AMQP\Flags\Exclusive::Flag | AMQP\Flags\AutoDelete::Flag;
$q->setFlags($flags);
var_dump($q->getFlags()->has($flags));

try {
    $q->setArgument('x-unsupported', new stdClass());
} catch (AMQP\Exceptions\Exception $e) {
    echo get_class($e), ': ', $e->getMessage(), PHP_EOL;
}
?>
--EXPECT--
AMQP\Exceptions\QueueException(406): Server channel error: 406, message: PRECONDITION_FAILED - queue 'queue1' in vhost '/' in use
AMQP\Exceptions\QueueException(404): Server channel error: 404, message: NOT_FOUND - no queue 'queue2' in vhost '/'
AMQP\Exceptions\QueueException(404): Server channel error: 404, message: NOT_FOUND - no exchange 'exchange' in vhost '/'
bool(true)
AMQP\Exceptions\QueueException: The value parameter must be of type bool, int, double, string, null, array, AMQP\Values\Timestamp, AMQP\Values\Decimal, or an implementation of AMQP\Values\Value.
