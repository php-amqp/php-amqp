--TEST--
Classes moved into the AMQP namespace keep their old names as aliases, except the classes keeping the int flags API
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
?>
--INI--
amqp.deprecate_aliases=0
--FILE--
<?php
$aliases = [
    'AMQPBasicProperties' => AMQP\BasicProperties::class,
    'AMQPChannel' => AMQP\Channel::class,
    'AMQPChannelException' => AMQP\ChannelException::class,
    'AMQPConnectionException' => AMQP\ConnectionException::class,
    'AMQPConnectionIO' => AMQP\ConnectionIO::class,
    'AMQPDecimal' => AMQP\Decimal::class,
    'AMQPEnvelope' => AMQP\Envelope::class,
    'AMQPEnvelopeException' => AMQP\EnvelopeException::class,
    'AMQPException' => AMQP\Exception::class,
    'AMQPExchangeException' => AMQP\ExchangeException::class,
    'AMQPQueueException' => AMQP\QueueException::class,
    'AMQPTimestamp' => AMQP\Timestamp::class,
    'AMQPValue' => AMQP\Value::class,
    'AMQPValueException' => AMQP\ValueException::class,
];

foreach ($aliases as $alias => $class) {
    echo $alias, ' => ', (new ReflectionClass($alias))->getName(), PHP_EOL;
}

// AMQPConnection, AMQPQueue and AMQPExchange stay their own classes with the pre-3.0 API
foreach (['AMQPConnection', 'AMQPQueue', 'AMQPExchange'] as $legacy) {
    echo (new ReflectionClass($legacy))->getName(), PHP_EOL;
}
var_dump(is_subclass_of(AMQPQueue::class, AMQP\Queue::class), is_subclass_of(AMQPExchange::class, AMQP\Exchange::class));

$timestamp = new AMQPTimestamp(1);
var_dump($timestamp instanceof AMQP\Timestamp, $timestamp instanceof AMQPValue, get_class($timestamp));

try {
    throw new AMQP\QueueException('thrown with the new name');
} catch (AMQPQueueException $e) {
    echo get_class($e), ': ', $e->getMessage(), PHP_EOL;
}

try {
    throw new AMQPChannelException('thrown with the old name');
} catch (AMQP\Exception $e) {
    echo get_class($e), ': ', $e->getMessage(), PHP_EOL;
}
?>
--EXPECT--
AMQPBasicProperties => AMQP\BasicProperties
AMQPChannel => AMQP\Channel
AMQPChannelException => AMQP\ChannelException
AMQPConnectionException => AMQP\ConnectionException
AMQPConnectionIO => AMQP\ConnectionIO
AMQPDecimal => AMQP\Decimal
AMQPEnvelope => AMQP\Envelope
AMQPEnvelopeException => AMQP\EnvelopeException
AMQPException => AMQP\Exception
AMQPExchangeException => AMQP\ExchangeException
AMQPQueueException => AMQP\QueueException
AMQPTimestamp => AMQP\Timestamp
AMQPValue => AMQP\Value
AMQPValueException => AMQP\ValueException
AMQPConnection
AMQPQueue
AMQPExchange
bool(false)
bool(false)
bool(true)
bool(true)
string(14) "AMQP\Timestamp"
AMQP\QueueException: thrown with the new name
AMQP\ChannelException: thrown with the old name
