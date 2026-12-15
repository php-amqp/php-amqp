--TEST--
Serialize custom AMQP value - errors
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (!getenv("PHP_AMQP_HOST")) print "skip PHP_AMQP_HOST environment variable is not set";
?>
--INI--
auto_prepend_file={PWD}/_legacy_connection.php.inc
--FILE--
<?php
$cnn = new AMQPConnection();
$cnn->setHost(getenv('PHP_AMQP_HOST'));
$cnn->connect();

$ch = new AMQP\Channel($cnn);

$ex = new AMQP\Exchange($ch);
$ex->setName('ex-' . bin2hex(random_bytes(32)));
$ex->setType(AMQP\ExchangeType::Fanout);
$ex->declare();

class RecursiveValue implements AMQP\Values\Value {
    public function toAmqpValue()
    {
        return $this;
    }
}

class NestedValue implements AMQP\Values\Value {
    private $v;

    public function __construct($v)
    {
        $this->v = $v;
    }

    public function toAmqpValue()
    {
        return $this->v;
    }
}

try {
    $ex->publish('msg', null, AMQP\Flags\None::Flag, ['headers' => ['x-val' => new RecursiveValue()]]);
} catch (AMQP\Exceptions\Exception $e) {
    var_dump($e->getMessage());
}
$ex->publish('msg', null, AMQP\Flags\None::Flag, ['headers' => ['x-val' => new NestedValue(new stdClass())]]);

$ex->publish('msg', null, AMQP\Flags\None::Flag, ['headers' => ['x-val' => new NestedValue(new NestedValue(new stdClass()))]]);

?>
==DONE==
--EXPECTF--
string(%d) "Maximum serialization depth of 128 reached while serializing value"

Warning: AMQP\Exchange::publish(): Ignoring field 'x-val' due to unsupported value type (object) in %s on line %d

Warning: AMQP\Exchange::publish(): Ignoring field 'x-val' due to unsupported value type (object) in %s on line %d
==DONE==