--TEST--
AMQPExchange setFlags()
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (!getenv("PHP_AMQP_HOST")) print "skip PHP_AMQP_HOST environment variable is not set";
?>
--FILE--
<?php
$cnn = new AMQPConnection();
$cnn->setHost(getenv('PHP_AMQP_HOST'));
$cnn->connect();
$ch = new AMQPChannel($cnn);
// Declare a new exchange
$ex = new AMQPExchange($ch);
$ex->setName('exchange-' . bin2hex(random_bytes(32)));
$ex->setType(AMQP_EX_TYPE_FANOUT);
$ex->setArguments(array("x-ha-policy" => "all"));
$ex->setFlags(AMQP_PASSIVE | AMQP_DURABLE | AMQP_AUTODELETE | AMQP_INTERNAL);

var_dump($ex);
?>
--EXPECTF--
object(AMQP\Exchange)#3 (9) {
  ["connection":"AMQP\Exchange":private]=>
  %a
  ["name":"AMQP\Exchange":private]=>
  string(%d) "exchange-%s"
  ["type":"AMQP\Exchange":private]=>
  string(6) "fanout"
  ["passive":"AMQP\Exchange":private]=>
  bool(true)
  ["durable":"AMQP\Exchange":private]=>
  bool(true)
  ["autoDelete":"AMQP\Exchange":private]=>
  bool(true)
  ["internal":"AMQP\Exchange":private]=>
  bool(true)
  ["arguments":"AMQP\Exchange":private]=>
  array(1) {
    ["x-ha-policy"]=>
    string(3) "all"
  }
}
