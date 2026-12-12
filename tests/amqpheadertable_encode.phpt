--TEST--
AMQP\Values\HeaderTable encodes the field tags and payloads of every type and decodes them back exactly
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (PHP_INT_SIZE !== 8) print "skip 64-bit only";
?>
--FILE--
<?php
use AMQP\Values\Boolean;
use AMQP\Values\Bytes;
use AMQP\Values\Decimal;
use AMQP\Values\FieldArray;
use AMQP\Values\Float32;
use AMQP\Values\Float64;
use AMQP\Values\HeaderTable;
use AMQP\Values\Int16;
use AMQP\Values\Int32;
use AMQP\Values\Int64;
use AMQP\Values\Int8;
use AMQP\Values\LongString;
use AMQP\Values\Timestamp;
use AMQP\Values\UInt16;
use AMQP\Values\UInt32;
use AMQP\Values\UInt64;
use AMQP\Values\UInt8;
use AMQP\Values\VoidValue;

// Tag and payload of the single field "k", after the table length and the key
function encodeField(mixed $value): string
{
    $encoded = bin2hex((new HeaderTable(['k' => $value]))->encode());
    return substr($encoded, 0, 2) === '00' ? substr($encoded, 12) : 'unexpected ' . $encoded;
}

$values = [
    'boolean' => new Boolean(true),
    'int8 min' => new Int8(-128),
    'int8 max' => new Int8(127),
    'uint8 max' => new UInt8(255),
    'int16 min' => new Int16(-32768),
    'uint16 max' => new UInt16(65535),
    'int32 min' => new Int32(-2147483648),
    'uint32 max' => new UInt32(4294967295),
    'int64 min' => new Int64(PHP_INT_MIN),
    'int64 max' => new Int64(PHP_INT_MAX),
    'int64 2^53+1' => new Int64(9007199254740993),
    'uint64 2^53+1' => new UInt64(9007199254740993),
    'uint64 PHP_INT_MAX+1' => new UInt64('9223372036854775808'),
    'uint64 max' => new UInt64('18446744073709551615'),
    'float32' => new Float32(1.5),
    'float32 inf' => new Float32(INF),
    'float64' => new Float64(1.5),
    'decimal' => new Decimal(2, 12345),
    'long string' => new LongString("a\0b"),
    'bytes' => new Bytes("a\0b"),
    'empty bytes' => new Bytes(''),
    'timestamp' => new Timestamp(1488578462),
    'void' => new VoidValue(),
    'empty array' => new FieldArray(),
    'empty table' => new HeaderTable(),
    'array' => new FieldArray([new UInt8(1), new Bytes('x')]),
    'table' => new HeaderTable(['a' => new Int16(1)]),
    'plain int' => 1,
    'plain float' => 1.5,
    'plain string' => 'x',
    'plain bool' => false,
    'plain null' => null,
    'plain list' => [1],
    'plain map' => ['a' => 'x'],
    'plain empty array' => [],
];

foreach ($values as $name => $value) {
    printf("%-21s %s\n", $name, encodeField($value));
}

echo "\nDecoded:\n";
$table = new HeaderTable($values);
$decoded = HeaderTable::decode($table->encode());
var_dump($decoded == $table);
var_dump($decoded->encode() === $table->encode());

foreach ($decoded as $name => $field) {
    $value = $field instanceof Decimal || $field instanceof Timestamp || $field instanceof HeaderTable
        ? $field
        : $field->getValue();
    printf(
        "%-21s %-10s %s\n",
        $name,
        (new ReflectionClass($field))->getShortName(),
        is_object($value) || is_array($value) ? get_debug_type($value) : var_export($value, true)
    );
}

echo "\nNested:\n";
var_dump($decoded->get('array')->getValue()[1]);
var_dump($decoded->get('table')->get('a'));
var_dump($decoded->get('plain empty array')->getValue());
var_dump(count($decoded->get('empty table')));

echo "\nInvalid:\n";
foreach (['', "\0\0\0", "\0\0\0\1", "\0\0\0\3\1k?", "\0\0\0\0trailing"] as $encoded) {
    try {
        HeaderTable::decode($encoded);
        echo "decoded\n";
    } catch (AMQP\Exceptions\ValueException $e) {
        echo get_class($e), ': ', $e->getMessage(), "\n";
    }
}
?>
==DONE==
--EXPECTF--
boolean               7401
int8 min              6280
int8 max              627f
uint8 max             42ff
int16 min             738000
uint16 max            75ffff
int32 min             4980000000
uint32 max            69ffffffff
int64 min             6c8000000000000000
int64 max             6c7fffffffffffffff
int64 2^53+1          6c0020000000000001
uint64 2^53+1         4c0020000000000001
uint64 PHP_INT_MAX+1  4c8000000000000000
uint64 max            4cffffffffffffffff
float32               663fc00000
float32 inf           667f800000
float64               643ff8000000000000
decimal               440200003039
long string           5300000003610062
bytes                 7800000003610062
empty bytes           7800000000
timestamp             540000000058b9e79e
void                  56
empty array           4100000000
empty table           4600000000
array                 41000000084201780000000178
table                 46000000050161730001
plain int             6c0000000000000001
plain float           643ff8000000000000
plain string          530000000178
plain bool            7400
plain null            56
plain list            41000000096c0000000000000001
plain map             46000000080161530000000178
plain empty array     4100000000

Decoded:
bool(true)
bool(true)
boolean               Boolean    true
int8 min              Int8       -128
int8 max              Int8       127
uint8 max             UInt8      255
int16 min             Int16      -32768
uint16 max            UInt16     65535
int32 min             Int32      -2147483648
uint32 max            UInt32     4294967295
int64 min             Int64      -9223372036854775807-1
int64 max             Int64      9223372036854775807
int64 2^53+1          Int64      9007199254740993
uint64 2^53+1         UInt64     9007199254740993
uint64 PHP_INT_MAX+1  UInt64     '9223372036854775808'
uint64 max            UInt64     '18446744073709551615'
float32               Float32    1.5
float32 inf           Float32    INF
float64               Float64    1.5
decimal               Decimal    AMQP\Values\Decimal
long string           LongString 'a' . "\0" . 'b'
bytes                 Bytes      'a' . "\0" . 'b'
empty bytes           Bytes      ''
timestamp             Timestamp  AMQP\Values\Timestamp
void                  VoidValue  NULL
empty array           FieldArray array
empty table           HeaderTable AMQP\Values\HeaderTable
array                 FieldArray array
table                 HeaderTable AMQP\Values\HeaderTable
plain int             Int64      1
plain float           Float64    1.5
plain string          LongString 'x'
plain bool            Boolean    false
plain null            VoidValue  NULL
plain list            FieldArray array
plain map             HeaderTable AMQP\Values\HeaderTable
plain empty array     FieldArray array

Nested:
object(AMQP\Values\Bytes)#%d (1) {
  ["value":"AMQP\Values\Bytes":private]=>
  string(1) "x"
}
object(AMQP\Values\Int16)#%d (1) {
  ["value":"AMQP\Values\Int16":private]=>
  int(1)
}
array(0) {
}
int(0)

Invalid:
AMQP\Exceptions\ValueException: Cannot decode the AMQP field table.
AMQP\Exceptions\ValueException: Cannot decode the AMQP field table.
AMQP\Exceptions\ValueException: Cannot decode the AMQP field table.
AMQP\Exceptions\ValueException: Cannot decode the AMQP field table.
AMQP\Exceptions\ValueException: Cannot decode the AMQP field table.
==DONE==
