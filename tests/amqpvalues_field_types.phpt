--TEST--
AMQP\Values field type classes validate and normalize their values
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (PHP_INT_SIZE !== 8) print "skip 64-bit only";
?>
--FILE--
<?php
declare(strict_types=1);

use AMQP\Values\Boolean;
use AMQP\Values\Bytes;
use AMQP\Values\FieldArray;
use AMQP\Values\Float32;
use AMQP\Values\Float64;
use AMQP\Values\HeaderTable;
use AMQP\Values\Int16;
use AMQP\Values\Int32;
use AMQP\Values\Int64;
use AMQP\Values\Int8;
use AMQP\Values\LongString;
use AMQP\Values\UInt16;
use AMQP\Values\UInt32;
use AMQP\Values\UInt64;
use AMQP\Values\UInt8;
use AMQP\Values\Value;
use AMQP\Values\VoidValue;

function attempt(callable $callable): void
{
    try {
        $value = $callable();
        echo get_debug_type($value), ' ', var_export($value->getValue(), true), "\n";
    } catch (Throwable $e) {
        echo get_class($e), ': ', $e->getMessage(), "\n";
    }
}

function types(FieldArray $array): string
{
    return implode(', ', array_map(get_debug_type(...), $array->getValue()));
}

echo "Ranges:\n";
foreach ([
    [Int8::class, -128, 127],
    [UInt8::class, 0, 255],
    [Int16::class, -32768, 32767],
    [UInt16::class, 0, 65535],
    [Int32::class, -2147483648, 2147483647],
    [UInt32::class, 0, 4294967295],
] as [$class, $min, $max]) {
    attempt(fn () => new $class($min));
    attempt(fn () => new $class($max));
    attempt(fn () => new $class($min - 1));
    attempt(fn () => new $class($max + 1));
}
attempt(fn () => new Int64(PHP_INT_MIN));
attempt(fn () => new Int64(PHP_INT_MAX));

echo "\nUInt64:\n";
attempt(fn () => new UInt64(0));
attempt(fn () => new UInt64(PHP_INT_MAX));
attempt(fn () => new UInt64('9223372036854775807'));
attempt(fn () => new UInt64('007'));
attempt(fn () => new UInt64('18446744073709551615'));
attempt(fn () => new UInt64('18446744073709551616'));
attempt(fn () => new UInt64(-1));
attempt(fn () => new UInt64('-1'));
attempt(fn () => new UInt64('-0'));
foreach (['', '-', '+1', ' 1', '1 ', '1e3', '0x10', '1.0'] as $invalid) {
    attempt(fn () => new UInt64($invalid));
}

echo "\nFloats:\n";
attempt(fn () => new Float32(1.1));
attempt(fn () => new Float32(-INF));
attempt(fn () => new Float32(3.4028234663852886e38));
attempt(fn () => new Float32(1e39));
attempt(fn () => new Float32(1));
attempt(fn () => new Float64(1.1));
var_dump(is_nan((new Float32(NAN))->getValue()));

echo "\nOthers:\n";
attempt(fn () => new Boolean(false));
attempt(fn () => new LongString("a\0b"));
attempt(fn () => new Bytes("a\0b"));
attempt(fn () => new VoidValue());
echo types(new FieldArray([1, 'x', [], ['k' => null], new Int8(1)])), "\n";
echo types(new FieldArray(['a' => 1.5, 'b' => true, 7 => [1]])), "\n";
var_dump((new FieldArray())->getValue());

echo "\nValue:\n";
$int8 = new Int8(1);
var_dump($int8 instanceof Value, $int8->toAmqpValue() === $int8);
foreach ([Boolean::class, Bytes::class, FieldArray::class, Float32::class, Float64::class, HeaderTable::class, Int16::class, Int32::class, Int64::class, Int8::class, LongString::class, UInt16::class, UInt32::class, UInt64::class, UInt8::class, VoidValue::class] as $class) {
    $reflection = new ReflectionClass($class);
    if (!$reflection->isFinal() || !$reflection->isReadOnly() || !$reflection->implementsInterface(Value::class)) {
        echo "$class is not a final readonly Value\n";
    }
}

echo "\nReadonly:\n";
try {
    $int8->__construct(2);
} catch (Error $e) {
    echo get_class($e), ': ', $e->getMessage(), "\n";
}
var_dump($int8->getValue());

echo "\nTypes:\n";
attempt(fn () => new Int8('1'));
attempt(fn () => new UInt64(1.0));
attempt(fn () => new FieldArray([new stdClass()]));

echo "\nSerialization:\n";
$values = [
    new Boolean(true),
    new Int8(-1),
    new UInt64('18446744073709551615'),
    new Float32(1.1),
    new Bytes("\0"),
    new VoidValue(),
    new FieldArray([new UInt16(1), 'x']),
];
foreach ($values as $value) {
    var_dump(unserialize(serialize($value)) == $value);
}
echo serialize(new Int8(-1)), "\n";
echo serialize(new VoidValue()), "\n";

foreach ([
    str_replace('i:-1;', 'i:128;', serialize(new Int8(-1))),
    str_replace('i:1;', 's:2:"-1";', serialize(new UInt64(1))),
    str_replace(':1:{s:5:"value";i:-1;}', ':0:{}', serialize(new Int8(-1))),
    str_replace('a:0:{}', 'a:1:{i:0;i:1;}', serialize(new FieldArray())),
    str_replace('i:1;', 's:20:"18446744073709551615";', serialize(new UInt64(1))),
] as $serialized) {
    try {
        $value = unserialize($serialized);
        echo get_debug_type($value), ' ', var_export($value->getValue(), true), "\n";
    } catch (Throwable $e) {
        echo get_class($e), ': ', $e->getMessage(), "\n";
    }
}
?>
==DONE==
--EXPECT--
Ranges:
AMQP\Values\Int8 -128
AMQP\Values\Int8 127
AMQP\Exceptions\ValueException: AMQP\Values\Int8 value must be an integer from -128 to 127.
AMQP\Exceptions\ValueException: AMQP\Values\Int8 value must be an integer from -128 to 127.
AMQP\Values\UInt8 0
AMQP\Values\UInt8 255
AMQP\Exceptions\ValueException: AMQP\Values\UInt8 value must be an integer from 0 to 255.
AMQP\Exceptions\ValueException: AMQP\Values\UInt8 value must be an integer from 0 to 255.
AMQP\Values\Int16 -32768
AMQP\Values\Int16 32767
AMQP\Exceptions\ValueException: AMQP\Values\Int16 value must be an integer from -32768 to 32767.
AMQP\Exceptions\ValueException: AMQP\Values\Int16 value must be an integer from -32768 to 32767.
AMQP\Values\UInt16 0
AMQP\Values\UInt16 65535
AMQP\Exceptions\ValueException: AMQP\Values\UInt16 value must be an integer from 0 to 65535.
AMQP\Exceptions\ValueException: AMQP\Values\UInt16 value must be an integer from 0 to 65535.
AMQP\Values\Int32 -2147483648
AMQP\Values\Int32 2147483647
AMQP\Exceptions\ValueException: AMQP\Values\Int32 value must be an integer from -2147483648 to 2147483647.
AMQP\Exceptions\ValueException: AMQP\Values\Int32 value must be an integer from -2147483648 to 2147483647.
AMQP\Values\UInt32 0
AMQP\Values\UInt32 4294967295
AMQP\Exceptions\ValueException: AMQP\Values\UInt32 value must be an integer from 0 to 4294967295.
AMQP\Exceptions\ValueException: AMQP\Values\UInt32 value must be an integer from 0 to 4294967295.
AMQP\Values\Int64 -9223372036854775807-1
AMQP\Values\Int64 9223372036854775807

UInt64:
AMQP\Values\UInt64 0
AMQP\Values\UInt64 9223372036854775807
AMQP\Values\UInt64 9223372036854775807
AMQP\Values\UInt64 7
AMQP\Values\UInt64 '18446744073709551615'
AMQP\Exceptions\ValueException: AMQP\Values\UInt64 value must be an integer from 0 to 18446744073709551615.
AMQP\Exceptions\ValueException: AMQP\Values\UInt64 value must be an integer from 0 to 18446744073709551615.
AMQP\Exceptions\ValueException: AMQP\Values\UInt64 value must be an integer from 0 to 18446744073709551615.
AMQP\Values\UInt64 0
AMQP\Exceptions\ValueException: AMQP\Values\UInt64 value must be an integer from 0 to 18446744073709551615.
AMQP\Exceptions\ValueException: AMQP\Values\UInt64 value must be an integer from 0 to 18446744073709551615.
AMQP\Exceptions\ValueException: AMQP\Values\UInt64 value must be an integer from 0 to 18446744073709551615.
AMQP\Exceptions\ValueException: AMQP\Values\UInt64 value must be an integer from 0 to 18446744073709551615.
AMQP\Exceptions\ValueException: AMQP\Values\UInt64 value must be an integer from 0 to 18446744073709551615.
AMQP\Exceptions\ValueException: AMQP\Values\UInt64 value must be an integer from 0 to 18446744073709551615.
AMQP\Exceptions\ValueException: AMQP\Values\UInt64 value must be an integer from 0 to 18446744073709551615.
AMQP\Exceptions\ValueException: AMQP\Values\UInt64 value must be an integer from 0 to 18446744073709551615.

Floats:
AMQP\Values\Float32 1.100000023841858
AMQP\Values\Float32 -INF
AMQP\Values\Float32 3.4028234663852886E+38
AMQP\Exceptions\ValueException: AMQP\Values\Float32 value is out of range.
AMQP\Values\Float32 1.0
AMQP\Values\Float64 1.1
bool(true)

Others:
AMQP\Values\Boolean false
AMQP\Values\LongString 'a' . "\0" . 'b'
AMQP\Values\Bytes 'a' . "\0" . 'b'
AMQP\Values\VoidValue NULL
AMQP\Values\Int64, AMQP\Values\LongString, AMQP\Values\FieldArray, AMQP\Values\HeaderTable, AMQP\Values\Int8
AMQP\Values\Float64, AMQP\Values\Boolean, AMQP\Values\FieldArray
array(0) {
}

Value:
bool(true)
bool(true)

Readonly:
Error: Cannot modify readonly property AMQP\Values\Int8::$value
int(1)

Types:
TypeError: AMQP\Values\Int8::__construct(): Argument #1 ($value) must be of type int, string given
TypeError: AMQP\Values\UInt64::__construct(): Argument #1 ($value) must be of type string|int, float given
AMQP\Exceptions\ValueException: Cannot use a value of type stdClass as AMQP field value.

Serialization:
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
O:16:"AMQP\Values\Int8":1:{s:5:"value";i:-1;}
O:21:"AMQP\Values\VoidValue":0:{}
AMQP\Exceptions\ValueException: AMQP\Values\Int8 value must be an integer from -128 to 127.
AMQP\Exceptions\ValueException: AMQP\Values\UInt64 value must be an integer from 0 to 18446744073709551615.
AMQP\Exceptions\ValueException: AMQP\Values\Int8 is not initialized.
AMQP\Exceptions\ValueException: AMQP\Values\FieldArray values must be value objects of an AMQP field type.
AMQP\Values\UInt64 '18446744073709551615'
==DONE==
