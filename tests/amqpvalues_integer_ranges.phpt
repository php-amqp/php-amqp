--TEST--
AMQP\Values integer types expose their range as MIN and MAX
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
?>
--FILE--
<?php
use AMQP\Exceptions\ValueException;

foreach (['Int8', 'UInt8', 'Int16', 'UInt16', 'Int32'] as $name) {
    $class = "AMQP\\Values\\$name";
    echo $name, ': ', $class::MIN, ' ', $class::MAX, "\n";

    var_dump((new $class($class::MIN))->getValue() === $class::MIN, (new $class($class::MAX))->getValue() === $class::MAX);
    /* On 32-bit PHP the bounds of Int32 are those of int, so one beyond is a float the int parameter rejects */
    foreach ([$class::MIN - 1, $class::MAX + 1] as $outside) {
        try {
            new $class($outside);
            echo "no exception\n";
        } catch (ValueException|TypeError $e) {
            echo "rejected\n";
        }
    }
}

/* Bounds beyond PHP_INT_MAX are strings of decimal digits */
$wide = PHP_INT_SIZE === 8;
var_dump(AMQP\Values\UInt32::MIN === 0, AMQP\Values\UInt32::MAX === ($wide ? 4294967295 : '4294967295'));
var_dump(AMQP\Values\Int64::MIN === ($wide ? PHP_INT_MIN : '-9223372036854775808'));
var_dump(AMQP\Values\Int64::MAX === ($wide ? PHP_INT_MAX : '9223372036854775807'));
var_dump(AMQP\Values\UInt64::MIN, AMQP\Values\UInt64::MAX);

var_dump((new AMQP\Values\UInt64(AMQP\Values\UInt64::MAX))->getValue() === AMQP\Values\UInt64::MAX);
try {
    new AMQP\Values\UInt64('18446744073709551616');
} catch (ValueException $e) {
    echo "rejected\n";
}

foreach (['Boolean', 'Float32', 'Float64', 'LongString', 'Bytes', 'FieldArray', 'HeaderTable', '_Void'] as $name) {
    if (defined("AMQP\\Values\\$name::MIN") || defined("AMQP\\Values\\$name::MAX")) {
        echo "$name has a range\n";
    }
}
?>
==DONE==
--EXPECT--
Int8: -128 127
bool(true)
bool(true)
rejected
rejected
UInt8: 0 255
bool(true)
bool(true)
rejected
rejected
Int16: -32768 32767
bool(true)
bool(true)
rejected
rejected
UInt16: 0 65535
bool(true)
bool(true)
rejected
rejected
Int32: -2147483648 2147483647
bool(true)
bool(true)
rejected
rejected
bool(true)
bool(true)
bool(true)
bool(true)
int(0)
string(20) "18446744073709551615"
bool(true)
rejected
==DONE==
