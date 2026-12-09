--TEST--
Publishing and consuming over an AMQP\Connection with the namespaced API
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (!getenv("PHP_AMQP_HOST")) print "skip PHP_AMQP_HOST environment variable is not set";
?>
--FILE--
<?php
use AMQP\BasicProperties;
use AMQP\Channel;
use AMQP\ConnectionInfo;
use AMQP\ConnectionPool;
use AMQP\DeliveryMode;
use AMQP\Envelope;
use AMQP\Exchange;
use AMQP\ExchangeType;
use AMQP\ExchangeFlags;
use AMQP\PublishFlags;
use AMQP\QueueFlags;
use AMQP\Queue;

$connection = (new ConnectionPool())->connect(
    ConnectionInfo::parse('amqp://guest:guest@' . getenv('PHP_AMQP_HOST') . '/%2F?read_timeout=2')
);
$channel = new Channel($connection);

$exchange = new Exchange($channel);
$exchange->setName('exchange-' . bin2hex(random_bytes(4)));
$exchange->setType(ExchangeType::Fanout);
$exchange->setFlags(ExchangeFlags::AUTODELETE);
$exchange->declareExchange();
var_dump($exchange->getType(), $exchange->getConnection() === $connection);

$exchange->setType('x-custom');
var_dump($exchange->getType());
$exchange->setType(null);
var_dump($exchange->getType());

$queue = new Queue($channel);
$queue->setFlags(QueueFlags::EXCLUSIVE);
$queue->declareQueue();
$queue->bind($exchange->getName());
var_dump($queue->getConnection() === $connection);

$exchange->publish('persistent', null, PublishFlags::NOPARAM, ['delivery_mode' => DeliveryMode::Persistent]);
$exchange->publish('transient', null, PublishFlags::NOPARAM, ['delivery_mode' => DeliveryMode::Transient->value]);

$queue->consume(static function (Envelope $envelope, Queue $queue) {
    echo $envelope->getBody(), ': ', $envelope->getDeliveryMode(), PHP_EOL;
    $queue->ack($envelope->getDeliveryTag());

    return $envelope->getBody() !== 'transient';
});

var_dump((new BasicProperties(deliveryMode: DeliveryMode::Persistent))->getDeliveryMode());
var_dump((new BasicProperties(deliveryMode: AMQP\DeliveryMode::Persistent))->getDeliveryMode());

try {
    new BasicProperties(deliveryMode: ExchangeType::Direct);
} catch (TypeError $e) {
    echo $e->getMessage(), PHP_EOL;
}
?>
--EXPECT--
string(6) "fanout"
bool(true)
string(8) "x-custom"
NULL
bool(true)
persistent: 2
transient: 1
int(2)
int(2)
AMQP\BasicProperties::__construct(): Argument #4 ($deliveryMode) must be of type AMQP\DeliveryMode|int, AMQP\ExchangeType given
