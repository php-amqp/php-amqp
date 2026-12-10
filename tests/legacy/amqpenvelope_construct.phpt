--TEST--
AMQPEnvelope construct
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
?>
--INI--
amqp.deprecate_aliases=0
error_reporting=E_ALL & ~E_DEPRECATED
--FILE--
<?php
var_dump(new AMQPEnvelope());
?>
--EXPECT--
object(AMQP\Envelope)#1 (20) {
  ["contentType":"AMQP\BasicProperties":private]=>
  NULL
  ["contentEncoding":"AMQP\BasicProperties":private]=>
  NULL
  ["headers":"AMQP\BasicProperties":private]=>
  array(0) {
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
  ["body":"AMQP\Envelope":private]=>
  string(0) ""
  ["consumerTag":"AMQP\Envelope":private]=>
  NULL
  ["deliveryTag":"AMQP\Envelope":private]=>
  NULL
  ["isRedelivery":"AMQP\Envelope":private]=>
  bool(false)
  ["exchangeName":"AMQP\Envelope":private]=>
  NULL
  ["routingKey":"AMQP\Envelope":private]=>
  string(0) ""
}
