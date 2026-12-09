--TEST--
AMQPQueue var_dump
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
$ex->setName('exchange1');
$ex->setType(AMQP\ExchangeType::Fanout);
$ex->declareExchange();
// Create a new queue
$q = new AMQPQueue($ch);
$q->setName('queue_var_dump');
$q->declareQueue();
var_dump($q);
?>
--EXPECTF--
object(AMQP\Queue)#5 (9) {
  ["connection":"AMQP\Queue":private]=>
  %a
  ["channel":"AMQP\Queue":private]=>
  %a
  ["name":"AMQP\Queue":private]=>
  string(14) "queue_var_dump"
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
