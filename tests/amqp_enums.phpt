--TEST--
AMQP\ExchangeType, AMQP\SaslMethod, AMQP\DeliveryMode and AMQP\Flags match the global constants
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
?>
--FILE--
<?php
foreach ([AMQP\ExchangeType::class, AMQP\SaslMethod::class, AMQP\DeliveryMode::class] as $enum) {
    echo $enum, PHP_EOL;
    foreach ($enum::cases() as $case) {
        echo '    ', $case->name, ' = ', var_export($case->value, true), PHP_EOL;
    }
}

var_dump(AMQP\ExchangeType::Direct->value === AMQP_EX_TYPE_DIRECT);
var_dump(AMQP\ExchangeType::Fanout->value === AMQP_EX_TYPE_FANOUT);
var_dump(AMQP\ExchangeType::Topic->value === AMQP_EX_TYPE_TOPIC);
var_dump(AMQP\ExchangeType::Headers->value === AMQP_EX_TYPE_HEADERS);
var_dump(AMQP\SaslMethod::Plain->value === AMQP_SASL_METHOD_PLAIN);
var_dump(AMQP\SaslMethod::External->value === AMQP_SASL_METHOD_EXTERNAL);
var_dump(AMQP\DeliveryMode::Transient->value === AMQP_DELIVERY_MODE_TRANSIENT);
var_dump(AMQP\DeliveryMode::Persistent->value === AMQP_DELIVERY_MODE_PERSISTENT);
var_dump(AMQP\ExchangeType::from('topic'), AMQP\DeliveryMode::tryFrom(3));

foreach ((new ReflectionClass(AMQP\Flags::class))->getConstants() as $name => $value) {
    if (constant('AMQP_' . $name) !== $value) {
        echo 'Mismatch for ', $name, PHP_EOL;
    }
}
echo count((new ReflectionClass(AMQP\Flags::class))->getConstants()), ' flags', PHP_EOL;
var_dump(AMQP\Flags::DURABLE | AMQP\Flags::AUTODELETE);

try {
    new AMQP\Flags();
} catch (Error $e) {
    echo $e->getMessage(), PHP_EOL;
}
?>
--EXPECT--
AMQP\ExchangeType
    Direct = 'direct'
    Fanout = 'fanout'
    Topic = 'topic'
    Headers = 'headers'
AMQP\SaslMethod
    Plain = 0
    External = 1
AMQP\DeliveryMode
    Transient = 1
    Persistent = 2
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
enum(AMQP\ExchangeType::Topic)
NULL
17 flags
int(18)
Call to private AMQP\Flags::__construct() from global scope
