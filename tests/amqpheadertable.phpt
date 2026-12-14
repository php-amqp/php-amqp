--TEST--
AMQP\Values\HeaderTable adds, replaces and removes fields in copies
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
?>
--FILE--
<?php
use AMQP\Values\Bytes;
use AMQP\Values\HeaderTable;
use AMQP\Values\Int32;
use AMQP\Values\Int8;
use AMQP\Values\LongString;
use AMQP\Values\UInt16;
use AMQP\Values\Value;

class Wrapped implements Value
{
    public function __construct(private mixed $value)
    {
    }

    public function toAmqpValue()
    {
        return $this->value;
    }
}

function fields(HeaderTable $table): string
{
    $fields = [];
    foreach ($table as $name => $field) {
        $fields[] = sprintf('%s=%s(%s)', $name, (new ReflectionClass($field))->getShortName(), $field instanceof HeaderTable ? count($field) : var_export($field->getValue(), true));
    }
    return implode(' ', $fields);
}

$table = new HeaderTable(['attempt' => new Int8(1), 'name' => 'x', 'binary' => new Bytes('x')]);
echo fields($table), "\n";

$edited = $table->with('attempt', new Int32(2));
echo fields($edited), "\n";
echo fields($table), "\n";

$added = $edited->with('plain', 5)->with('wrapped', new Wrapped(new UInt16(3)))->with('nested', ['a' => 1]);
echo fields($added), "\n";

$removed = $added->without('name');
echo fields($removed), "\n";
var_dump($removed->without('missing') === $removed);
echo fields($added), "\n";

echo "\nLookup:\n";
var_dump($table->has('attempt'), $table->has('missing'));
var_dump($table->get('binary'));
var_dump($table->get('missing'));
var_dump(count($table), count(new HeaderTable()));
var_dump(array_keys($table->getFields()));
var_dump($table->toAmqpValue() === $table);

echo "\nNumeric names:\n";
$numeric = new HeaderTable([1 => 'one', '2' => 'two']);
var_dump($numeric->has('1'), $numeric->has('2'));
var_dump(array_keys($numeric->getFields()));
echo bin2hex($numeric->encode()), "\n";
echo fields($numeric->with('3', 'three')->without('1')), "\n";

echo "\nInvalid:\n";
foreach ([
    fn () => new HeaderTable([str_repeat('x', 256) => 1]),
    fn () => new HeaderTable(["a\0b" => 1]),
    fn () => $table->with(str_repeat('x', 256), 1),
    fn () => $table->with('object', new stdClass()),
    fn () => new HeaderTable(['wrapped' => new Wrapped(new stdClass())]),
] as $callable) {
    try {
        $callable();
        echo "accepted\n";
    } catch (AMQP\Exceptions\ValueException $e) {
        echo get_class($e), ': ', $e->getMessage(), "\n";
    }
}
var_dump(strlen(array_key_first((new HeaderTable([str_repeat('x', 255) => 1]))->getFields())));

echo "\nSerialization:\n";
$restored = unserialize(serialize($added));
var_dump($restored == $added);
echo fields($restored), "\n";
try {
    unserialize(str_replace('O:16:"AMQP\Values\Int8":1:{s:5:"value";i:1;}', 'i:1;', serialize($table)));
} catch (AMQP\Exceptions\ValueException $e) {
    echo get_class($e), ': ', $e->getMessage(), "\n";
}
?>
==DONE==
--EXPECTF--
attempt=Int8(1) name=LongString('x') binary=Bytes('x')
attempt=Int32(2) name=LongString('x') binary=Bytes('x')
attempt=Int8(1) name=LongString('x') binary=Bytes('x')
attempt=Int32(2) name=LongString('x') binary=Bytes('x') plain=Int64(5) wrapped=UInt16(3) nested=HeaderTable(1)
attempt=Int32(2) binary=Bytes('x') plain=Int64(5) wrapped=UInt16(3) nested=HeaderTable(1)
bool(true)
attempt=Int32(2) name=LongString('x') binary=Bytes('x') plain=Int64(5) wrapped=UInt16(3) nested=HeaderTable(1)

Lookup:
bool(true)
bool(false)
object(AMQP\Values\Bytes)#%d (1) {
  ["value":"AMQP\Values\Bytes":private]=>
  string(1) "x"
}
NULL
int(3)
int(0)
array(3) {
  [0]=>
  string(7) "attempt"
  [1]=>
  string(4) "name"
  [2]=>
  string(6) "binary"
}
bool(true)

Numeric names:
bool(true)
bool(true)
array(2) {
  [0]=>
  int(1)
  [1]=>
  int(2)
}
00000014013153000000036f6e650132530000000374776f
2=LongString('two') 3=LongString('three')

Invalid:
AMQP\Exceptions\ValueException: AMQP table keys must fit in a short string and cannot contain NUL.
AMQP\Exceptions\ValueException: AMQP table keys must fit in a short string and cannot contain NUL.
AMQP\Exceptions\ValueException: AMQP table keys must fit in a short string and cannot contain NUL.
AMQP\Exceptions\ValueException: Cannot use a value of type stdClass as AMQP field value.
AMQP\Exceptions\ValueException: Cannot use a value of type stdClass as AMQP field value.
int(255)

Serialization:
bool(true)
attempt=Int32(2) name=LongString('x') binary=Bytes('x') plain=Int64(5) wrapped=UInt16(3) nested=HeaderTable(1)
AMQP\Exceptions\ValueException: AMQP\Values\HeaderTable fields must be value objects of an AMQP field type.
==DONE==
