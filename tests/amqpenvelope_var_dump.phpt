--TEST--
AMQPEnvelope var_dump
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (!getenv("PHP_AMQP_HOST")) print "skip PHP_AMQP_HOST environment variable is not set";
?>
--INI--
auto_prepend_file={PWD}/_legacy_connection.php.inc
--FILE--
<?php
require '_test_helpers.php.inc';

$cnn = new AMQPConnection();
$cnn->setHost(getenv('PHP_AMQP_HOST'));
$cnn->connect();
$ch = new AMQP\Channel($cnn);
// Declare a new exchange
$ex = new AMQP\Exchange($ch);
$ex->setName('exchange1');
$ex->setType(AMQP\ExchangeType::Fanout);
$ex->declareExchange();
// Create a new queue
$q = new AMQP\Queue($ch);
$q->setName('queue1' . bin2hex(random_bytes(32)));
$q->declareQueue();
// Bind it on the exchange to routing.key
$q->bind($ex->getName(), 'routing.*');
// Publish a message to the exchange with a routing key
$ex->publish('message', 'routing.1');
$ex->publish('message', 'routing.1', AMQP\Flags\None::Flag, array("headers" => array("test" => "passed")));

// Read from the queue
$q->consume("consumeThings");
$q->consume("consumeThings", AMQP\Flags\None::Flag);
?>
--EXPECTF--
object(AMQP\Envelope)#7 (20) {
  ["contentType":"AMQP\BasicProperties":private]=>
  string(10) "text/plain"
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
  int(0)
  ["type":"AMQP\BasicProperties":private]=>
  NULL
  ["userId":"AMQP\BasicProperties":private]=>
  NULL
  ["appId":"AMQP\BasicProperties":private]=>
  NULL
  ["clusterId":"AMQP\BasicProperties":private]=>
  NULL
  ["body":"AMQP\Envelope":private]=>
  string(7) "message"
  ["consumerTag":"AMQP\Envelope":private]=>
  string(31) "amq.ctag-%s"
  ["deliveryTag":"AMQP\Envelope":private]=>
  int(1)
  ["isRedelivery":"AMQP\Envelope":private]=>
  bool(false)
  ["exchangeName":"AMQP\Envelope":private]=>
  string(9) "exchange1"
  ["routingKey":"AMQP\Envelope":private]=>
  string(9) "routing.1"
}
object(AMQP\Envelope)#7 (20) {
  ["contentType":"AMQP\BasicProperties":private]=>
  string(10) "text/plain"
  ["contentEncoding":"AMQP\BasicProperties":private]=>
  NULL
  ["headers":"AMQP\BasicProperties":private]=>
  array(1) {
    ["test"]=>
    string(6) "passed"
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
  int(0)
  ["type":"AMQP\BasicProperties":private]=>
  NULL
  ["userId":"AMQP\BasicProperties":private]=>
  NULL
  ["appId":"AMQP\BasicProperties":private]=>
  NULL
  ["clusterId":"AMQP\BasicProperties":private]=>
  NULL
  ["body":"AMQP\Envelope":private]=>
  string(7) "message"
  ["consumerTag":"AMQP\Envelope":private]=>
  string(31) "amq.ctag-%s"
  ["deliveryTag":"AMQP\Envelope":private]=>
  int(2)
  ["isRedelivery":"AMQP\Envelope":private]=>
  bool(false)
  ["exchangeName":"AMQP\Envelope":private]=>
  string(9) "exchange1"
  ["routingKey":"AMQP\Envelope":private]=>
  string(9) "routing.1"
}
