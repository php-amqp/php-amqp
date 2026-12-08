--TEST--
AMQPDecimal on 32-bit PHP accepts any non-negative significand
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (PHP_INT_SIZE !== 4) print "skip 32-bit only, see amqpdecimal.phpt";
?>
--FILE--
<?php
$decimal = new AMQPDecimal(1, 2);
var_dump($decimal->getExponent(), $decimal->getSignificand());

$decimal = new AMQPDecimal(AMQPDecimal::EXPONENT_MAX, PHP_INT_MAX);
var_dump($decimal->getExponent(), $decimal->getSignificand());

try {
    new AMQPDecimal(1, -1);
} catch (AMQPValueException $e) {
    echo $e->getMessage() . "\n";
}

var_dump(AMQPDecimal::SIGNIFICAND_MIN);
var_dump(AMQPDecimal::SIGNIFICAND_MAX === PHP_INT_MAX);
?>
==END==
--EXPECT--
int(1)
int(2)
int(255)
int(2147483647)
Decimal significand value must be unsigned.
int(0)
bool(true)
==END==
