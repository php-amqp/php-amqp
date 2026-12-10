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
    'AMQPChannelException' => AMQP\Exceptions\ChannelException::class,
    'AMQPConnectionException' => AMQP\Exceptions\ConnectionException::class,
    'AMQPConnectionIO' => AMQP\ConnectionIO::class,
    'AMQPDecimal' => AMQP\Values\Decimal::class,
    'AMQPEnvelope' => AMQP\Envelope::class,
    'AMQPEnvelopeException' => AMQP\Exceptions\EnvelopeException::class,
    'AMQPException' => AMQP\Exceptions\Exception::class,
    'AMQPExchangeException' => AMQP\Exceptions\ExchangeException::class,
    'AMQPQueueException' => AMQP\Exceptions\QueueException::class,
    'AMQPTimestamp' => AMQP\Values\Timestamp::class,
    'AMQPValue' => AMQP\Values\Value::class,
    'AMQPValueException' => AMQP\Exceptions\ValueException::class,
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
var_dump($timestamp instanceof AMQP\Values\Timestamp, $timestamp instanceof AMQPValue, get_class($timestamp));

try {
    throw new AMQP\Exceptions\QueueException('thrown with the new name');
} catch (AMQPQueueException $e) {
    echo get_class($e), ': ', $e->getMessage(), PHP_EOL;
}

try {
    throw new AMQPChannelException('thrown with the old name');
} catch (AMQP\Exceptions\Exception $e) {
    echo get_class($e), ': ', $e->getMessage(), PHP_EOL;
}
?>
--EXPECT--
AMQPBasicProperties => AMQP\BasicProperties
AMQPChannel => AMQP\Channel
AMQPChannelException => AMQP\Exceptions\ChannelException
AMQPConnectionException => AMQP\Exceptions\ConnectionException
AMQPConnectionIO => AMQP\ConnectionIO
AMQPDecimal => AMQP\Values\Decimal
AMQPEnvelope => AMQP\Envelope
AMQPEnvelopeException => AMQP\Exceptions\EnvelopeException
AMQPException => AMQP\Exceptions\Exception
AMQPExchangeException => AMQP\Exceptions\ExchangeException
AMQPQueueException => AMQP\Exceptions\QueueException
AMQPTimestamp => AMQP\Values\Timestamp
AMQPValue => AMQP\Values\Value
AMQPValueException => AMQP\Exceptions\ValueException
AMQPConnection
AMQPQueue
AMQPExchange
bool(false)
bool(false)
bool(true)
bool(true)
string(21) "AMQP\Values\Timestamp"
AMQP\Exceptions\QueueException: thrown with the new name
AMQP\Exceptions\ChannelException: thrown with the old name
