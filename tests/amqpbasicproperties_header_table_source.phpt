--TEST--
AMQP\BasicProperties keeps the headers only as header table and converts it for getHeaders()
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
?>
--FILE--
<?php
use AMQP\BasicProperties;
use AMQP\Envelope;
use AMQP\Values\HeaderTable;
use AMQP\Values\Int32;
use AMQP\Values\Timestamp;

function types(HeaderTable $table): string {
    $types = [];
    foreach ($table as $name => $value) {
        $types[] = $name . ':' . (new ReflectionClass($value))->getShortName();
    }
    return implode(', ', $types);
}

echo "no headers property\n";
var_dump(property_exists(BasicProperties::class, 'headers'));

echo "constructed headers get the types publishing gives them\n";
$properties = new BasicProperties(headers: ['int' => 1, 'string' => 'a', 'float' => 1.5, 'bool' => true, 'null' => null, 'list' => [1, 2], 'map' => ['x' => 1], 'ts' => new Timestamp('9007199254740993')]);
echo types($properties->getHeaderTable()), "\n";
var_dump($properties->getHeaders() == ['int' => 1, 'string' => 'a', 'float' => 1.5, 'bool' => true, 'null' => null, 'list' => [1, 2], 'map' => ['x' => 1], 'ts' => new Timestamp('9007199254740993')]);

echo "value objects are converted at construction\n";
$properties = new BasicProperties(headers: ['attempt' => new Int32(2)]);
var_dump($properties->getHeaders());
echo types($properties->getHeaderTable()), "\n";

echo "unsupported values are dropped at construction\n";
$properties = new BasicProperties(headers: ['ok' => 1, 'bad' => new stdClass(), 0 => 'numeric']);
var_dump($properties->getHeaders());

echo "getHeaders() returns a new array every call\n";
$headers = $properties->getHeaders();
$headers['ok'] = 2;
var_dump($properties->getHeaders()['ok']);

echo "var_dump() shows the headers after contentEncoding\n";
var_dump(new BasicProperties(contentType: 'text/plain', headers: ['a' => 1]));

echo "serialized under headerTable only\n";
$serialized = serialize(new BasicProperties(headers: ['attempt' => new Int32(2)]));
var_dump(str_contains($serialized, 's:7:"headers"'), str_contains($serialized, 's:11:"headerTable"'));
echo types(unserialize($serialized)->getHeaderTable()), "\n";
var_dump(str_contains(serialize(new BasicProperties()), 'header'));

echo "3.x data with a headers array\n";
$old = 'O:20:"AMQP\BasicProperties":14:{s:11:"contentType";N;s:15:"contentEncoding";N;s:7:"headers";a:1:{s:7:"x-retry";i:3;}s:12:"deliveryMode";i:1;s:8:"priority";i:0;s:13:"correlationId";N;s:7:"replyTo";N;s:10:"expiration";N;s:9:"messageId";N;s:9:"timestamp";N;s:4:"type";N;s:6:"userId";N;s:5:"appId";N;s:9:"clusterId";N;}';
$properties = unserialize($old);
var_dump($properties->getHeaders());
echo types($properties->getHeaderTable()), "\n";

echo "headerTable wins over headers\n";
$both = str_replace('s:9:"clusterId";N;}', 's:9:"clusterId";N;s:11:"headerTable";' . serialize((new HeaderTable())->with('x-retry', new Int32(4))) . '}', str_replace(':14:{', ':15:{', $old));
var_dump(unserialize($both)->getHeaders());

echo "malformed headers\n";
foreach (['s:7:"headers";s:1:"x";', 's:11:"headerTable";a:0:{}'] as $replacement) {
    try {
        unserialize(str_replace('s:7:"headers";a:1:{s:7:"x-retry";i:3;}', $replacement, $old));
    } catch (ValueError $e) {
        echo $e->getMessage(), "\n";
    }
}

echo "unserializing an initialized object fails\n";
$properties = new BasicProperties(headers: ['a' => 1]);
try {
    $properties->__unserialize(['headers' => ['b' => 2]]);
} catch (Error $e) {
    echo get_class($e), ": ", $e->getMessage(), "\n";
}
var_dump($properties->getHeaders());

echo "getHeader() and hasHeader() read the table\n";
$envelope = unserialize(str_replace('O:20:"AMQP\BasicProperties":14:{', 'O:13:"AMQP\Envelope":14:{', $old));
var_dump($envelope->hasHeader('x-retry'), $envelope->getHeader('x-retry'), $envelope->hasHeader('missing'), $envelope->getHeader('missing'));
$envelope = new Envelope();
var_dump($envelope->getHeaders(), $envelope->hasHeader('x'), $envelope->getHeader('x'));

echo "a subclass may declare its own headers property\n";
readonly class Message extends BasicProperties {
    public array $headers;
    public function __construct() {
        parent::__construct(headers: ['amqp' => 1]);
        $this->headers = ['own' => 2];
    }
}
$message = unserialize(serialize(new Message()));
var_dump($message->headers, $message->getHeaders());
?>
==DONE==
--EXPECTF--
no headers property
bool(false)
constructed headers get the types publishing gives them
int:Int64, string:LongString, float:Float64, bool:Boolean, null:VoidValue, list:FieldArray, map:HeaderTable, ts:Timestamp
bool(true)
value objects are converted at construction
array(1) {
  ["attempt"]=>
  int(2)
}
attempt:Int32
unsupported values are dropped at construction

Warning: AMQP\BasicProperties::__construct(): Ignoring field 'bad' due to unsupported value type (object) in %s on line %d

Warning: AMQP\BasicProperties::__construct(): Ignoring non-string header field '0' in %s on line %d
array(1) {
  ["ok"]=>
  int(1)
}
getHeaders() returns a new array every call
int(1)
var_dump() shows the headers after contentEncoding
object(AMQP\BasicProperties)#%d (14) {
  ["contentType":"AMQP\BasicProperties":private]=>
  string(10) "text/plain"
  ["contentEncoding":"AMQP\BasicProperties":private]=>
  NULL
  ["headers":"AMQP\BasicProperties":private]=>
  array(1) {
    ["a"]=>
    int(1)
  }
  ["deliveryMode":"AMQP\BasicProperties":private]=>
  int(1)
  ["priority":"AMQP\BasicProperties":private]=>
  int(0)
  ["correlationId":"AMQP\BasicProperties":private]=>
  NULL
  ["replyTo":"AMQP\BasicProperties":private]=>
  NULL
  ["expiration":"AMQP\BasicProperties":private]=>
  NULL
  ["messageId":"AMQP\BasicProperties":private]=>
  NULL
  ["timestamp":"AMQP\BasicProperties":private]=>
  NULL
  ["type":"AMQP\BasicProperties":private]=>
  NULL
  ["userId":"AMQP\BasicProperties":private]=>
  NULL
  ["appId":"AMQP\BasicProperties":private]=>
  NULL
  ["clusterId":"AMQP\BasicProperties":private]=>
  NULL
}
serialized under headerTable only
bool(false)
bool(true)
attempt:Int32
bool(false)
3.x data with a headers array
array(1) {
  ["x-retry"]=>
  int(3)
}
x-retry:Int64
headerTable wins over headers
array(1) {
  ["x-retry"]=>
  int(4)
}
malformed headers
AMQP\BasicProperties::__unserialize(): Argument #1 ($data) must hold an array as headers
AMQP\BasicProperties::__unserialize(): Argument #1 ($data) must hold an AMQP\Values\HeaderTable as headerTable
unserializing an initialized object fails
Error: Cannot modify readonly property AMQP\BasicProperties::$contentType
array(1) {
  ["a"]=>
  int(1)
}
getHeader() and hasHeader() read the table
bool(true)
int(3)
bool(false)
NULL
array(0) {
}
bool(false)
NULL
a subclass may declare its own headers property
array(1) {
  ["own"]=>
  int(2)
}
array(1) {
  ["amqp"]=>
  int(1)
}
==DONE==
