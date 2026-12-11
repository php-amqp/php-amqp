--TEST--
Objects serialized by 2.x under the unnamespaced class names unserialize with their property values
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
?>
--FILE--
<?php
// Written by 2.x, which mangles private properties with the unnamespaced declaring class. \0 stands for a NUL byte.
$fixtures = [
    'O:19:"AMQPBasicProperties":14:{s:32:"\0AMQPBasicProperties\0contentType";s:10:"text/plain";s:36:"\0AMQPBasicProperties\0contentEncoding";N;s:28:"\0AMQPBasicProperties\0headers";a:1:{s:7:"x-retry";i:3;}s:33:"\0AMQPBasicProperties\0deliveryMode";i:2;s:29:"\0AMQPBasicProperties\0priority";i:5;s:34:"\0AMQPBasicProperties\0correlationId";s:11:"correlation";s:28:"\0AMQPBasicProperties\0replyTo";N;s:31:"\0AMQPBasicProperties\0expiration";N;s:30:"\0AMQPBasicProperties\0messageId";s:7:"message";s:30:"\0AMQPBasicProperties\0timestamp";i:1700000000;s:25:"\0AMQPBasicProperties\0type";N;s:27:"\0AMQPBasicProperties\0userId";N;s:26:"\0AMQPBasicProperties\0appId";s:3:"app";s:30:"\0AMQPBasicProperties\0clusterId";N;}',
    'O:12:"AMQPEnvelope":20:{s:32:"\0AMQPBasicProperties\0contentType";s:10:"text/plain";s:36:"\0AMQPBasicProperties\0contentEncoding";N;s:28:"\0AMQPBasicProperties\0headers";a:1:{s:7:"x-retry";i:3;}s:33:"\0AMQPBasicProperties\0deliveryMode";i:2;s:29:"\0AMQPBasicProperties\0priority";i:5;s:34:"\0AMQPBasicProperties\0correlationId";s:11:"correlation";s:28:"\0AMQPBasicProperties\0replyTo";N;s:31:"\0AMQPBasicProperties\0expiration";N;s:30:"\0AMQPBasicProperties\0messageId";s:7:"message";s:30:"\0AMQPBasicProperties\0timestamp";i:1700000000;s:25:"\0AMQPBasicProperties\0type";N;s:27:"\0AMQPBasicProperties\0userId";N;s:26:"\0AMQPBasicProperties\0appId";s:3:"app";s:30:"\0AMQPBasicProperties\0clusterId";N;s:18:"\0AMQPEnvelope\0body";s:5:"hello";s:25:"\0AMQPEnvelope\0consumerTag";s:8:"consumer";s:25:"\0AMQPEnvelope\0deliveryTag";i:7;s:26:"\0AMQPEnvelope\0isRedelivery";b:1;s:26:"\0AMQPEnvelope\0exchangeName";s:8:"exchange";s:24:"\0AMQPEnvelope\0routingKey";s:11:"routing.key";}',
    'O:11:"AMQPDecimal":2:{s:21:"\0AMQPDecimal\0exponent";i:2;s:24:"\0AMQPDecimal\0significand";i:12345;}',
    'O:13:"AMQPTimestamp":1:{s:24:"\0AMQPTimestamp\0timestamp";d:1700000000.5;}',
];

foreach ($fixtures as $fixture) {
    $object = unserialize(str_replace('\0', "\0", $fixture));
    echo get_class($object), PHP_EOL;

    if ($object instanceof AMQP\BasicProperties) {
        var_dump(
            $object->getContentType(),
            $object->getHeaders(),
            $object->getDeliveryMode(),
            $object->getPriority(),
            $object->getCorrelationId(),
            $object->getMessageId(),
            $object->getTimestamp(),
            $object->getAppId()
        );
    }
    if ($object instanceof AMQP\Envelope) {
        var_dump(
            $object->getBody(),
            $object->getConsumerTag(),
            $object->getDeliveryTag(),
            $object->isRedelivery(),
            $object->getExchangeName(),
            $object->getRoutingKey()
        );
    }
    if ($object instanceof AMQP\Values\Decimal) {
        var_dump($object->getExponent(), $object->getSignificand());
    }
    if ($object instanceof AMQP\Values\Timestamp) {
        var_dump($object->getTimestamp());
    }
}

// Data serialized by 3.0 round-trips
$properties = unserialize(serialize(new AMQP\BasicProperties(contentType: 'application/json', deliveryMode: 2)));
var_dump($properties->getContentType(), $properties->getDeliveryMode());
$decimal = unserialize(serialize(new AMQP\Values\Decimal(3, 42)));
var_dump($decimal->getExponent(), $decimal->getSignificand());

// Properties mangled with a class that is not an ancestor are rejected
try {
    unserialize('O:11:"AMQPDecimal":1:{s:18:"' . "\0stdClass\0exponent" . '";i:2;}');
} catch (ValueError $e) {
    echo $e->getMessage(), PHP_EOL;
}

// Values of the declared properties are validated
try {
    unserialize(str_replace('\0', "\0", 'O:13:"AMQPTimestamp":1:{s:24:"\0AMQPTimestamp\0timestamp";s:3:"now";}'));
} catch (AMQP\Exceptions\ValueException $e) {
    echo $e->getMessage(), PHP_EOL;
}
?>
--EXPECT--
AMQP\BasicProperties
string(10) "text/plain"
array(1) {
  ["x-retry"]=>
  int(3)
}
int(2)
int(5)
string(11) "correlation"
string(7) "message"
int(1700000000)
string(3) "app"
AMQP\Envelope
string(10) "text/plain"
array(1) {
  ["x-retry"]=>
  int(3)
}
int(2)
int(5)
string(11) "correlation"
string(7) "message"
int(1700000000)
string(3) "app"
string(5) "hello"
string(8) "consumer"
int(7)
bool(true)
string(8) "exchange"
string(11) "routing.key"
AMQP\Values\Decimal
int(2)
int(12345)
AMQP\Values\Timestamp
string(10) "1700000000"
string(16) "application/json"
int(2)
int(3)
int(42)
AMQP\Values\Decimal::__unserialize(): Argument #1 ($data) contains property exponent of unrelated class stdClass
The timestamp parameter must be a string of decimal digits.
