--TEST--
AMQPDecimal
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
?>
--FILE--
<?php

$decimal = new AMQP\Values\Decimal(1, 2);
var_dump($decimal->getExponent(), $decimal->getSignificand());
var_dump($decimal === $decimal->toAmqpValue());
var_dump($decimal instanceof AMQP\Values\Value);

try {
    new AMQP\Values\Decimal(-1, 1);
} catch (AMQP\Exceptions\ValueException $e) {
    echo $e->getMessage() . "\n";
}

try {
    new AMQP\Values\Decimal(1, -1);
} catch (AMQP\Exceptions\ValueException $e) {
    echo $e->getMessage() . "\n";
}


try {
    new AMQP\Values\Decimal(AMQP\Values\Decimal::EXPONENT_MAX+1, 1);
} catch (AMQP\Exceptions\ValueException $e) {
    echo $e->getMessage() . "\n";
}

// On 32-bit PHP, SIGNIFICAND_MAX is PHP_INT_MAX as 4294967295 is not an int there
$decimal = new AMQP\Values\Decimal(AMQP\Values\Decimal::EXPONENT_MAX, AMQP\Values\Decimal::SIGNIFICAND_MAX);
var_dump($decimal->getExponent(), $decimal->getSignificand() === AMQP\Values\Decimal::SIGNIFICAND_MAX);


var_dump((new ReflectionClass("AMQPDecimal"))->isFinal());

var_dump(AMQP\Values\Decimal::EXPONENT_MIN);
var_dump(AMQP\Values\Decimal::EXPONENT_MAX);
var_dump(AMQP\Values\Decimal::SIGNIFICAND_MIN);
var_dump(AMQP\Values\Decimal::SIGNIFICAND_MAX === min(PHP_INT_MAX, 4294967295));
var_dump((new AMQP\Values\Decimal(0, AMQP\Values\Decimal::SIGNIFICAND_MAX))->getSignificand() === AMQP\Values\Decimal::SIGNIFICAND_MAX);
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
