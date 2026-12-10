--TEST--
Unserializing subclasses keeps calling __wakeup() and keeps references between properties
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
?>
--FILE--
<?php
#[AllowDynamicProperties]
class Properties extends AMQP\BasicProperties
{
    public array $shared = [];
    public array $alias = [];
    public int $typed = 0;
    public bool $wokenUp = false;

    public function __wakeup(): void
    {
        $this->wokenUp = true;
    }
}

$properties = new Properties(contentType: 'text/plain', headers: ['x-retry' => 1]);
$properties->alias = &$properties->shared;
$copy = unserialize(serialize($properties));

var_dump($copy->wokenUp, $copy->getContentType(), $copy->getHeaders());

$copy->shared[] = 'shared';
var_dump($copy->alias);

// The reference keeps the property type
$copy->typed = 1;
$reference = &$copy->typed;
try {
    $reference = 'not an int';
} catch (TypeError $e) {
    echo $e->getMessage(), PHP_EOL;
}

// Dynamic properties keep their references too
$dynamic = new Properties();
$dynamic->first = 1;
$dynamic->second = &$dynamic->first;
$copy = unserialize(serialize($dynamic));
$copy->first = 2;
var_dump($copy->second);

var_dump(unserialize(serialize(new AMQP\Values\Timestamp(1700000000)))->getTimestamp());
?>
--EXPECT--
bool(true)
string(10) "text/plain"
array(1) {
  ["x-retry"]=>
  int(1)
}
array(1) {
  [0]=>
  string(6) "shared"
}
Cannot assign string to reference held by property Properties::$typed of type int
int(2)
float(1700000000)
