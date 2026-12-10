--TEST--
BasicProperties, Envelope, Decimal and Timestamp are readonly and round-trip through serialize()
--SKIPIF--
<?php if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded"; ?>
--FILE--
<?php
foreach ([AMQP\BasicProperties::class, AMQP\Envelope::class, AMQP\Values\Decimal::class, AMQP\Values\Timestamp::class] as $class) {
    $properties = (new ReflectionClass($class))->getProperties();
    $readonly = array_filter($properties, static fn (ReflectionProperty $p) => $p->isReadOnly());
    echo $class, ': ', (new ReflectionClass($class))->isReadOnly() ? 'readonly' : 'mutable', ', ',
        count($readonly), '/', count($properties), ' readonly properties', PHP_EOL;
}

// new initializes every property, the getters do not hit uninitialized properties
$envelope = new AMQP\Envelope();
var_dump($envelope->getBody(), $envelope->getDeliveryTag(), $envelope->getHeaders(), $envelope->getDeliveryMode());

$properties = new AMQP\BasicProperties(contentType: 'text/plain', headers: ['a' => 1], timestamp: 42, appId: 'app');
var_dump($properties->getContentType(), $properties->getContentEncoding(), $properties->getTimestamp());

foreach ([$properties, $envelope, new AMQP\Values\Decimal(2, 12345), new AMQP\Values\Timestamp(1.5)] as $value) {
    var_dump(unserialize(serialize($value)) == $value);
}

try {
    $properties->__construct(contentType: 'again');
} catch (Error $e) {
    echo get_class($e), ': ', $e->getMessage(), PHP_EOL;
}

try {
    (new AMQP\Envelope())->__construct();
} catch (Error $e) {
    echo get_class($e), ': ', $e->getMessage(), PHP_EOL;
}

try {
    (new AMQP\Values\Decimal(1, 2))->__construct(3, 4);
} catch (Error $e) {
    echo get_class($e), ': ', $e->getMessage(), PHP_EOL;
}

try {
    $envelope->dynamic = true;
} catch (Error $e) {
    echo get_class($e), ': ', $e->getMessage(), PHP_EOL;
}

// Data serialized by 2.x mangles the private properties with the old class name
$payload = 'O:19:"AMQPBasicProperties":1:{s:32:"' . "\0" . 'AMQPBasicProperties' . "\0" . 'contentType";s:10:"text/plain";}';
try {
    unserialize($payload);
} catch (Error $e) {
    echo get_class($e), ': ', $e->getMessage(), PHP_EOL;
}
?>
--EXPECT--
AMQP\BasicProperties: readonly, 14/14 readonly properties
AMQP\Envelope: readonly, 6/6 readonly properties
AMQP\Values\Decimal: readonly, 2/2 readonly properties
AMQP\Values\Timestamp: readonly, 1/1 readonly properties
string(0) ""
NULL
array(0) {
}
int(1)
string(10) "text/plain"
NULL
int(42)
bool(true)
bool(true)
bool(true)
bool(true)
Error: Cannot modify readonly property AMQP\BasicProperties::$contentType
Error: Cannot modify readonly property AMQP\Envelope::$body
Error: Cannot modify readonly property AMQP\Values\Decimal::$exponent
Error: Cannot create dynamic property AMQP\Envelope::$dynamic
Error: Cannot create dynamic property AMQP\BasicProperties::$contentType
