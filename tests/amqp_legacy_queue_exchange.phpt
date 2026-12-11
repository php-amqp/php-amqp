--TEST--
AMQPQueue and AMQPExchange keep the int flags API
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (!getenv("PHP_AMQP_HOST")) print "skip PHP_AMQP_HOST environment variable is not set";
?>
--INI--
amqp.deprecate_aliases=0
error_reporting=E_ALL & ~E_DEPRECATED
--FILE--
<?php
$cnn = new AMQPConnection();
$cnn->setHost(getenv('PHP_AMQP_HOST'));
$cnn->connect();
$ch = new AMQPChannel($cnn);

$ex = new AMQPExchange($ch);
$ex->setName('exchange-' . bin2hex(random_bytes(16)));
$ex->setType(AMQP_EX_TYPE_FANOUT);
$ex->setFlags(AMQP_AUTODELETE);
var_dump($ex->getFlags());
$ex->declareExchange();

$q = new AMQPQueue($ch);
$q->setName('queue-' . bin2hex(random_bytes(16)));
$q->setFlags(AMQP_EXCLUSIVE | AMQP_AUTODELETE);
var_dump($q->getFlags());
$q->declareQueue();
$q->bind($ex->getName());

$ex->publish('one', null, AMQP_NOPARAM);
$ex->publish('two', null, AMQP_MANDATORY);

$envelope = $q->get(AMQP_NOPARAM);
echo $envelope->getBody(), PHP_EOL;
$q->nack($envelope->getDeliveryTag(), AMQP_REQUEUE);

$q->consume(function (AMQPEnvelope $envelope, AMQPQueue $queue) {
    echo $envelope->getBody(), ' via ', get_class($queue), PHP_EOL;
    $queue->ack($envelope->getDeliveryTag());

    return $envelope->getBody() !== 'two';
});

var_dump($q->delete(AMQP_IFEMPTY));
$ex->delete(null, AMQP_IFUNUSED);

// A new style queue does not accept ints
try {
    (new AMQP\Queue($ch))->setFlags(AMQP_DURABLE);
} catch (TypeError $e) {
    echo $e->getMessage(), PHP_EOL;
}
?>
--EXPECT--
int(16)
int(24)
one
one via AMQPQueue
two via AMQPQueue
int(0)
AMQP\Queue::setFlags(): Argument #1 ($flags) must be of type AMQP\Flags\QueueFlags, int given
