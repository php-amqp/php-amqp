--TEST--
AMQP\ExchangeType, AMQP\SaslMethod, AMQP\DeliveryMode and the flag classes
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
var_dump(AMQP\ExchangeType::from('topic'), AMQP\DeliveryMode::tryFrom(3));

$flagClasses = [
    AMQP\QueueFlags::class,
    AMQP\ExchangeFlags::class,
    AMQP\ConsumeFlags::class,
    AMQP\AckFlags::class,
    AMQP\DeleteFlags::class,
    AMQP\PublishFlags::class,
];
foreach ($flagClasses as $class) {
    $refl = new ReflectionClass($class);
    echo $class, $refl->isFinal() ? ' (final)' : '', PHP_EOL;
    foreach ($refl->getConstants() as $name => $value) {
        echo '    ', $name, ' = ', $value, PHP_EOL;
    }
}
var_dump(AMQP\QueueFlags::DURABLE | AMQP\QueueFlags::AUTODELETE);

try {
    new AMQP\QueueFlags();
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
enum(AMQP\ExchangeType::Topic)
NULL
AMQP\QueueFlags (final)
    NOPARAM = 0
    DURABLE = 2
    PASSIVE = 4
    EXCLUSIVE = 8
    AUTODELETE = 16
AMQP\ExchangeFlags (final)
    NOPARAM = 0
    DURABLE = 2
    PASSIVE = 4
    AUTODELETE = 16
    INTERNAL = 32
AMQP\ConsumeFlags (final)
    NOPARAM = 0
    JUST_CONSUME = 1
    NOLOCAL = 64
    AUTOACK = 128
    NB_CONSUME = 32768
AMQP\AckFlags (final)
    NOPARAM = 0
    MULTIPLE = 4096
    REQUEUE = 16384
AMQP\DeleteFlags (final)
    NOPARAM = 0
    IFEMPTY = 256
    IFUNUSED = 512
AMQP\PublishFlags (final)
    NOPARAM = 0
    MANDATORY = 1024
    IMMEDIATE = 2048
int(18)
Call to private AMQP\QueueFlags::__construct() from global scope
