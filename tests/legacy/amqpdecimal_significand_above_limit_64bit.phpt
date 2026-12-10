--TEST--
AMQPDecimal rejects significands above 4294967295
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (PHP_INT_SIZE < 8) print "skip 64-bit only, no 32-bit int exceeds the significand limit";
?>
--INI--
amqp.deprecate_aliases=0
error_reporting=E_ALL & ~E_DEPRECATED
--FILE--
<?php
var_dump(AMQPDecimal::SIGNIFICAND_MAX);

try {
    new AMQPDecimal(1, AMQPDecimal::SIGNIFICAND_MAX + 1);
} catch (AMQPValueException $e) {
    echo $e->getMessage() . "\n";
}
?>
==END==
--EXPECT--
int(4294967295)
Decimal significand value must be less than 4294967295.
==END==
