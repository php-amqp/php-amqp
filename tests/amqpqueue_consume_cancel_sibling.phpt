--TEST--
A cancelled consumer's buffered delivery belongs to its channel even when another channel uses the same tag
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (!getenv("PHP_AMQP_HOST")) print "skip PHP_AMQP_HOST environment variable is not set";
?>
--FILE--
<?php
use AMQP\{Channel, ConnectionInfo, ConnectionPool, Envelope, Exchange, Queue};
use AMQP\Flags\{Exclusive, JustConsume};

$connection = (new ConnectionPool())->connect(ConnectionInfo::create([
    'host' => getenv('PHP_AMQP_HOST'),
    'readTimeout' => 5,
]));
$active = new Queue(new Channel($connection));
$sibling = new Queue(new Channel($connection));
foreach ([$active, $sibling] as $queue) {
    $queue->setFlags(Exclusive::Flag);
    $queue->declareQueue();
}
$active->consume(consumerTag: 'shared');
$sibling->getChannel()->qos(0, 2);
$publisher = new Exchange($sibling->getChannel());
$publisher->publish('first', $sibling->getName());
$publisher->publish('buffered', $sibling->getName());
$sibling->consume(function (Envelope $message, Queue $queue) {
    echo $message->getBody(), PHP_EOL;
    $queue->ack($message->getDeliveryTag());
    return false;
}, consumerTag: 'shared');
$sibling->cancel();
$sibling->purge();

// Reading the buffered delivery must reject it on the sibling, even though the active tag matches.
$publisher->publish('active', $active->getName());
$active->consume(function (Envelope $message, Queue $queue) use ($active) {
    var_dump($queue === $active);
    echo $message->getBody(), PHP_EOL;
    $queue->ack($message->getDeliveryTag());
    return false;
}, JustConsume::Flag);

$message = $sibling->get();
echo $message->getBody(), PHP_EOL;
var_dump($message->isRedelivery());
$sibling->ack($message->getDeliveryTag());
?>
--EXPECT--
first
bool(true)
active
buffered
bool(true)
