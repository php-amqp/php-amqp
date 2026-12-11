--TEST--
AMQPDecimal
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
?>
--INI--
amqp.deprecate_aliases=0
error_reporting=E_ALL & ~E_DEPRECATED
--FILE--
<?php

$decimal = new AMQPDecimal(1, 2);
var_dump($decimal->getExponent(), $decimal->getSignificand());
var_dump($decimal === $decimal->toAmqpValue());
var_dump($decimal instanceof AMQPValue);

try {
    new AMQPDecimal(-1, 1);
} catch (AMQPValueException $e) {
    echo $e->getMessage() . "\n";
}

try {
    new AMQPDecimal(1, -1);
} catch (AMQPValueException $e) {
    echo $e->getMessage() . "\n";
}


try {
    new AMQPDecimal(AMQPDecimal::EXPONENT_MAX+1, 1);
} catch (AMQPValueException $e) {
    echo $e->getMessage() . "\n";
}

// On 32-bit PHP, SIGNIFICAND_MAX is PHP_INT_MAX as 4294967295 is not an int there
$decimal = new AMQPDecimal(AMQPDecimal::EXPONENT_MAX, AMQPDecimal::SIGNIFICAND_MAX);
var_dump($decimal->getExponent(), $decimal->getSignificand() === AMQPDecimal::SIGNIFICAND_MAX);


var_dump((new ReflectionClass("AMQPDecimal"))->isFinal());

var_dump(AMQPDecimal::EXPONENT_MIN);
var_dump(AMQPDecimal::EXPONENT_MAX);
var_dump(AMQPDecimal::SIGNIFICAND_MIN);
var_dump(AMQPDecimal::SIGNIFICAND_MAX === min(PHP_INT_MAX, 4294967295));
var_dump((new AMQPDecimal(0, AMQPDecimal::SIGNIFICAND_MAX))->getSignificand() === AMQPDecimal::SIGNIFICAND_MAX);
?>

==END==
--EXPECT--
int(1)
int(2)
bool(true)
bool(true)
Decimal exponent value must be unsigned.
Decimal significand value must be unsigned.
Decimal exponent value must be less than 255.
int(255)
bool(true)
bool(true)
int(0)
int(255)
int(0)
bool(true)
bool(true)

==END==
