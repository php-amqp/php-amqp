--TEST--
AMQPDecimal rejects significands above 4294967295
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (PHP_INT_SIZE < 8) print "skip 64-bit only, no 32-bit int exceeds the significand limit";
?>
--FILE--
<?php
var_dump(AMQP\Decimal::SIGNIFICAND_MAX);

try {
    new AMQP\Decimal(1, AMQP\Decimal::SIGNIFICAND_MAX + 1);
} catch (AMQP\ValueException $e) {
    echo $e->getMessage() . "\n";
}
?>
==END==
--EXPECT--
int(4294967295)
Decimal significand value must be less than 4294967295.
==END==
