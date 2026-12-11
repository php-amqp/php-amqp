--TEST--
AMQPTimestamp
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
?>
--FILE--
<?php

$timestamp = new AMQP\Values\Timestamp(100000);
var_dump($timestamp->getTimestamp(), (string) $timestamp);
var_dump($timestamp === $timestamp->toAmqpValue());
var_dump($timestamp instanceof AMQP\Values\Value);

$timestamp = new AMQP\Values\Timestamp(100000.1);
var_dump($timestamp->getTimestamp(), (string) $timestamp);

try {
    new AMQP\Values\Timestamp(AMQP\Values\Timestamp::MIN - 1);
} catch (AMQP\Exceptions\ValueException $e) {
    echo $e->getMessage() . "\n";
}

try {
    new AMQP\Values\Timestamp(INF);
} catch (AMQP\Exceptions\ValueException $e) {
    echo $e->getMessage() . "\n";
}

var_dump((new ReflectionClass("AMQPTimestamp"))->isFinal());

var_dump(number_format(AMQP\Values\Timestamp::MAX, 0, '.', '_'));
var_dump(AMQP\Values\Timestamp::MIN);
?>

==END==
--EXPECTF--
string(6) "100000"
string(6) "100000"
bool(true)
bool(true)
string(6) "100000"
string(6) "100000"
The timestamp parameter must be greater than 0.
The timestamp parameter must be less than 18446744073709551616.
bool(true)
string(26) "18_446_744_073_709_551_616"
float(0)

==END==