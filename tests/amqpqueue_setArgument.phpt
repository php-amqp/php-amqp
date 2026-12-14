--TEST--
AMQPQueue::setArgument() test
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (!getenv("PHP_AMQP_HOST")) print "skip PHP_AMQP_HOST environment variable is not set";
?>
--INI--
auto_prepend_file={PWD}/_legacy_connection.php.inc
--FILE--
<?php
$credentials = array();

$cnn = new AMQPConnection($credentials);
$cnn->setHost(getenv('PHP_AMQP_HOST'));
$cnn->connect();

$ch = new AMQP\Channel($cnn);

$heartbeat   = 10;
$q_dead_name = 'test.queue.dead.' . bin2hex(random_bytes(32));
$q_name      = 'test.queue.' . bin2hex(random_bytes(32));

$q = new AMQP\Queue($ch);
$q->setName($q_name);
$q->setFlags(AMQP\Flags\AutoDelete::Flag);
$q->declareQueue();

var_dump($q);

class MyValue implements AMQP\Values\Value {
    public function toAmqpValue() { return "foo"; }
}

$q_dead = new AMQP\Queue($ch);
$q_dead->setName($q_dead_name);
$q_dead->setArgument('x-dead-letter-exchange', '');
$q_dead->setArgument('x-dead-letter-routing-key', $q_name);
$q_dead->setArgument('x-message-ttl', $heartbeat * 10 * 1000);
$q_dead->setArgument('x-null', null);
$q_dead->setArgument('x-array', [0, 3]);
$q_dead->setArgument('x-hash', ['foo' => 'bar']);
$q_dead->setArgument('x-timestamp', new AMQP\Values\Timestamp(404));
$q_dead->setArgument('x-decimal', new AMQP\Values\Decimal(1, 2));
$q_dead->setArgument('x-custom-value', new MyValue());
$q_dead->setFlags(AMQP\Flags\AutoDelete::Flag);
$q_dead->declareQueue();

var_dump($q_dead);
$q_dead->removeArgument('x-null');
$q_dead->removeArgument('x-does-not-exist');
var_dump($q_dead);
?>
--EXPECTF--
object(AMQP\Queue)#%d (%d) {
  ["connection":"AMQP\Queue":private]=>
  %a
  ["channel":"AMQP\Queue":private]=>
  %a
  ["name":"AMQP\Queue":private]=>
  string(%d) "test.queue.%s"
  ["consumerTag":"AMQP\Queue":private]=>
  NULL
  ["passive":"AMQP\Queue":private]=>
  bool(false)
  ["durable":"AMQP\Queue":private]=>
  bool(false)
  ["exclusive":"AMQP\Queue":private]=>
  bool(false)
  ["autoDelete":"AMQP\Queue":private]=>
  bool(true)
  ["arguments":"AMQP\Queue":private]=>
  array(0) {
  }
}
object(AMQP\Queue)#%d (%d) {
  ["connection":"AMQP\Queue":private]=>
  %a
  ["channel":"AMQP\Queue":private]=>
  %a
  ["name":"AMQP\Queue":private]=>
  string(%d) "test.queue.dead.%s"
  ["consumerTag":"AMQP\Queue":private]=>
  NULL
  ["passive":"AMQP\Queue":private]=>
  bool(false)
  ["durable":"AMQP\Queue":private]=>
  bool(false)
  ["exclusive":"AMQP\Queue":private]=>
  bool(false)
  ["autoDelete":"AMQP\Queue":private]=>
  bool(true)
  ["arguments":"AMQP\Queue":private]=>
  array(%d) {
    ["x-dead-letter-exchange"]=>
    string(0) ""
    ["x-dead-letter-routing-key"]=>
    string(%d) "test.queue.%s"
    ["x-message-ttl"]=>
    int(100000)
    ["x-null"]=>
    NULL
    ["x-array"]=>
    array(2) {
      [0]=>
      int(0)
      [1]=>
      int(3)
    }
    ["x-hash"]=>
    array(1) {
      ["foo"]=>
      string(3) "bar"
    }
    ["x-timestamp"]=>
    object(AMQP\Values\Timestamp)#%d (%d) {
      ["timestamp":"AMQP\Values\Timestamp":private]=>
      string(3) "404"
    }
    ["x-decimal"]=>
    object(AMQP\Values\Decimal)#%d (%d) {
      ["exponent":"AMQP\Values\Decimal":private]=>
      int(1)
      ["significand":"AMQP\Values\Decimal":private]=>
      int(2)
    }
    ["x-custom-value"]=>
    object(MyValue)#%d (%d) {
    }
  }
}
object(AMQP\Queue)#%d (%d) {
  ["connection":"AMQP\Queue":private]=>
  %a
  ["channel":"AMQP\Queue":private]=>
  %a
  ["name":"AMQP\Queue":private]=>
  string(%d) "test.queue.dead.%s"
  ["consumerTag":"AMQP\Queue":private]=>
  NULL
  ["passive":"AMQP\Queue":private]=>
  bool(false)
  ["durable":"AMQP\Queue":private]=>
  bool(false)
  ["exclusive":"AMQP\Queue":private]=>
  bool(false)
  ["autoDelete":"AMQP\Queue":private]=>
  bool(true)
  ["arguments":"AMQP\Queue":private]=>
  array(%d) {
    ["x-dead-letter-exchange"]=>
    string(0) ""
    ["x-dead-letter-routing-key"]=>
    string(%d) "test.queue.%s"
    ["x-message-ttl"]=>
    int(100000)
    ["x-array"]=>
    array(2) {
      [0]=>
      int(0)
      [1]=>
      int(3)
    }
    ["x-hash"]=>
    array(1) {
      ["foo"]=>
      string(3) "bar"
    }
    ["x-timestamp"]=>
    object(AMQP\Values\Timestamp)#%d (%d) {
      ["timestamp":"AMQP\Values\Timestamp":private]=>
      string(3) "404"
    }
    ["x-decimal"]=>
    object(AMQP\Values\Decimal)#%d (%d) {
      ["exponent":"AMQP\Values\Decimal":private]=>
      int(1)
      ["significand":"AMQP\Values\Decimal":private]=>
      int(2)
    }
    ["x-custom-value"]=>
    object(MyValue)#%d (%d) {
    }
  }
}
