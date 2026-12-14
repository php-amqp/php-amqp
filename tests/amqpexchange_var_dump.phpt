--TEST--
AMQPExchange var_dump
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
// Declare a new exchange
$ex = new AMQP\Exchange($ch);
$ex->setName('exchange-' . bin2hex(random_bytes(32)));
$ex->setType(AMQP\ExchangeType::Fanout);
var_dump($ex);
$ex->setArguments(array("x-ha-policy" => "all"));
var_dump($ex);
?>
--EXPECTF--
object(AMQP\Exchange)#3 (9) {
  ["connection":"AMQP\Exchange":private]=>
  %a
  ["channel":"AMQP\Exchange":private]=>
  %a
  ["name":"AMQP\Exchange":private]=>
  string(%d) "exchange-%s"
  ["type":"AMQP\Exchange":private]=>
  string(6) "fanout"
  ["passive":"AMQP\Exchange":private]=>
  bool(false)
  ["durable":"AMQP\Exchange":private]=>
  bool(false)
  ["autoDelete":"AMQP\Exchange":private]=>
  bool(false)
  ["internal":"AMQP\Exchange":private]=>
  bool(false)
  ["arguments":"AMQP\Exchange":private]=>
  array(0) {
  }
}
object(AMQP\Exchange)#3 (9) {
  ["connection":"AMQP\Exchange":private]=>
  %a
  ["channel":"AMQP\Exchange":private]=>
  %a
  ["name":"AMQP\Exchange":private]=>
  string(%d) "exchange-%s"
  ["type":"AMQP\Exchange":private]=>
  string(6) "fanout"
  ["passive":"AMQP\Exchange":private]=>
  bool(false)
  ["durable":"AMQP\Exchange":private]=>
  bool(false)
  ["autoDelete":"AMQP\Exchange":private]=>
  bool(false)
  ["internal":"AMQP\Exchange":private]=>
  bool(false)
  ["arguments":"AMQP\Exchange":private]=>
  array(1) {
    ["x-ha-policy"]=>
    string(3) "all"
  }
}
