--TEST--
AMQP\Envelope::getHeaderTable() keeps the types of received headers to forward them unchanged or with one field edited
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (!getenv("PHP_AMQP_HOST")) print "skip PHP_AMQP_HOST environment variable is not set";
elseif (PHP_INT_SIZE !== 8) print "skip 64-bit only";
?>
--INI--
auto_prepend_file={PWD}/_legacy_connection.php.inc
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
use AMQP\Values\UInt8;
use AMQP\Values\_Void;

$cnn = new AMQPConnection();
$cnn->setHost(getenv('PHP_AMQP_HOST'));
$cnn->connect();

$ch = new AMQP\Channel($cnn);

$ex = new AMQP\Exchange($ch);
$ex->setName('exchange-' . bin2hex(random_bytes(32)));
$ex->setType(AMQP\ExchangeType::Fanout);
$ex->declareExchange();

$q = new AMQP\Queue($ch);
$q->setName('queue-' . bin2hex(random_bytes(32)));
$q->declareQueue();
$q->bind($ex->getName());

function publishAndGet(AMQP\Exchange $ex, AMQP\Queue $q, array|HeaderTable $headers): AMQP\Envelope
{
    $ex->publish('message', null, AMQP\Flags\None::Flag, ['headers' => $headers]);
    return $q->get(AMQP\Flags\AutoAck::Flag);
}

function describe(HeaderTable $table): void
{
    $fields = $table->getFields();
    ksort($fields);
    foreach ($fields as $name => $field) {
        $value = match (true) {
            $field instanceof HeaderTable => 'table of ' . count($field),
            $field instanceof FieldArray => 'array of ' . count($field->getValue()),
            $field instanceof Decimal => $field->getExponent() . '/' . $field->getSignificand(),
            $field instanceof Timestamp => (string) $field,
            default => var_export($field->getValue(), true),
        };
        printf("%-13s %-11s %s\n", $name, (new ReflectionClass($field))->getShortName(), $value);
    }
}

// UInt64 is left out, RabbitMQ forwards it as Int64, see amqpheadertable_encode.phpt for its encoding
$sent = new HeaderTable([
    'attempt' => new Int8(1),
    'boolean' => new Boolean(true),
    'uint8' => new UInt8(255),
    'int16' => new Int16(-32768),
    'uint16' => new UInt16(65535),
    'int32' => new Int32(-2147483648),
    'uint32' => new UInt32(4294967295),
    'int64' => new Int64(9007199254740993),
    'float32' => new Float32(1.1),
    'float64' => new Float64(1.1),
    'decimal' => new Decimal(2, 12345),
    'long string' => new LongString("a\0b"),
    'bytes' => new Bytes("a\0b"),
    'timestamp' => new Timestamp(1488578462),
    'void' => new _Void(),
    'empty array' => new FieldArray(),
    'empty table' => new HeaderTable(),
    'array' => new FieldArray([new UInt8(1), new Bytes('x'), new HeaderTable(['k' => new Int16(2)])]),
    'table' => new HeaderTable(['a' => new UInt32(1), 'b' => new FieldArray([new Float32(0.5)])]),
]);

echo "Received:\n";
$received = publishAndGet($ex, $q, $sent);
$table = $received->getHeaderTable();
describe($table);
var_dump($table == $sent);

echo "\nPlain headers:\n";
var_dump(bin2hex($received->getHeader('bytes')), $received->getHeader('uint32'), $received->getHeader('empty table'));

echo "\nForwarded unchanged:\n";
$forwarded = publishAndGet($ex, $q, $table)->getHeaderTable();
var_dump($forwarded == $sent);
var_dump($forwarded->encode() === $table->encode());

echo "\nForwarded with one field edited:\n";
$edited = publishAndGet($ex, $q, $table->with('attempt', new Int32(2))->without('void'))->getHeaderTable();
var_dump($edited == $sent->with('attempt', new Int32(2))->without('void'));
var_dump($edited->get('attempt'));
var_dump($edited->has('void'));

echo "\nValue objects in plain headers:\n";
describe(publishAndGet($ex, $q, ['narrow' => new Int8(3), 'binary' => new Bytes('x'), 'plain' => 3, 'nested' => ['t' => $table->get('table')]])->getHeaderTable());

echo "\nWithout received headers:\n";
var_dump(count(publishAndGet($ex, $q, [])->getHeaderTable()));
describe((new AMQP\BasicProperties(headers: ['n' => 1, 'f' => 1.5, 's' => 's', 'l' => [], 'm' => ['k' => true]]))->getHeaderTable());
var_dump(count((new AMQP\Envelope())->getHeaderTable()));

echo "\nCopies:\n";
var_dump(unserialize(serialize($received))->getHeaderTable() == $sent);
var_dump((clone $received)->getHeaderTable() == $sent);
var_dump(unserialize(serialize(new AMQP\Envelope()))->getHeaderTable() == new HeaderTable());

$ex->delete();
$q->delete();
?>
==DONE==
--EXPECTF--
Received:
array         FieldArray  array of 3
attempt       Int8        1
boolean       Boolean     true
bytes         Bytes       'a' . "\0" . 'b'
decimal       Decimal     2/12345
empty array   FieldArray  array of 0
empty table   HeaderTable table of 0
float32       Float32     1.100000023841858
float64       Float64     1.1
int16         Int16       -32768
int32         Int32       -2147483648
int64         Int64       9007199254740993
long string   LongString  'a' . "\0" . 'b'
table         HeaderTable table of 2
timestamp     Timestamp   1488578462
uint16        UInt16      65535
uint32        UInt32      4294967295
uint8         UInt8       255
void          _Void       NULL
bool(true)

Plain headers:
string(6) "610062"
int(4294967295)
array(0) {
}

Forwarded unchanged:
bool(true)
bool(true)

Forwarded with one field edited:
bool(true)
object(AMQP\Values\Int32)#%d (1) {
  ["value":"AMQP\Values\Int32":private]=>
  int(2)
}
bool(false)

Value objects in plain headers:
binary        Bytes       'x'
narrow        Int8        3
nested        HeaderTable table of 1
plain         Int64       3

Without received headers:
int(0)
f             Float64     1.5
l             FieldArray  array of 0
m             HeaderTable table of 1
n             Int64       1
s             LongString  's'
int(0)

Copies:
bool(true)
bool(true)
bool(true)
==DONE==
