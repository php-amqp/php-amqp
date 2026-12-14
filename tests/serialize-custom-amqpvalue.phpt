--TEST--
Serialize custom AMQP value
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

$q = new AMQP\Queue($ch);
$q->setName('q-' . bin2hex(random_bytes(32)));
$q->declare();
$q->bind($ex->getName());

class MyAmqpValue implements AMQP\Values\Value {
    public function toAmqpValue()
    {
        return 'foo';
    }
}

class MyNestedAmqpValue implements AMQP\Values\Value {
    private $val;
    public function __construct($val) {
        $this->val = $val;
    }

    public function toAmqpValue() {
        return $this->val;
    }
}

$ex->publish('msg', null, AMQP\Flags\None::Flag, ['headers' => [
    'x-val' => new MyAmqpValue(),
    'x-nested' => new MyNestedAmqpValue(new MyAmqpValue()),
    'x-array' => [new MyNestedAmqpValue(new MyAmqpValue())],
    'x-array-nested' => new MyNestedAmqpValue([new MyNestedAmqpValue(1), 2]),
    'x-nested-decimal' => new MyNestedAmqpValue(new AMQP\Values\Decimal(1, 2345)),
    'x-nested-timestamp' => new MyNestedAmqpValue(new AMQP\Values\Timestamp(987))
]]);

$msg = $q->get(AMQP\Flags\AutoAck::Flag);

var_dump($msg->getHeader('x-val'));
var_dump($msg->getHeader('x-nested'));
var_dump($msg->getHeader('x-array'));
var_dump($msg->getHeader('x-array-nested'));
var_dump($msg->getHeader('x-nested-decimal')->getExponent());
var_dump($msg->getHeader('x-nested-decimal')->getSignificand());
var_dump($msg->getHeader('x-nested-timestamp')->getTimestamp());
?>
==DONE==
--EXPECT--
string(3) "foo"
string(3) "foo"
array(1) {
  [0]=>
  string(3) "foo"
}
array(2) {
  [0]=>
  int(1)
  [1]=>
  int(2)
}
int(1)
int(2345)
string(3) "987"
==DONE==