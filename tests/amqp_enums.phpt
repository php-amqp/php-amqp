--TEST--
AMQP\ExchangeType, AMQP\SaslMethod and AMQP\DeliveryMode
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
