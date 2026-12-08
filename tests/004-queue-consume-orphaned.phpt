--TEST--
AMQPQueue - orphaned envelope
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

$channel1 = new AMQPChannel($cnn);

$ex1 = new AMQPExchange($channel1);
$ex1->setName('ex1-' . bin2hex(random_bytes(32)));
$ex1->setType(AMQP_EX_TYPE_FANOUT);
$ex1->declareExchange();

$q1 = new AMQPQueue($channel1);
$q1->setName('q1-' . bin2hex(random_bytes(32)));
$q1->declareQueue();
$q1->bind($ex1->getName());

$ex1->publish("test passed");
$ex1->publish("test orphaned");

// With AMQP_AUTOACK, deliveries buffered after cancel() cannot be requeued and still surface as orphaned
$q1->consume(function (AMQPEnvelope $message, AMQPQueue $queue) {
    return false;
}, AMQP_AUTOACK);

$q1->cancel();

$q1 = null;

$q2 = new AMQPQueue($channel1);
$q2->setName('q1-' . bin2hex(random_bytes(32)));
$q2->declareQueue();
$q2->bind($ex1->getName());


try {
    $q2->consume(function (AMQPEnvelope $message, AMQPQueue $queue) {
        $queue->ack($message->getDeliveryTag());
        return false;
    });

} catch (AMQPEnvelopeException $e) {
    echo  get_class($e), ': ', $e->getMessage(), ':', PHP_EOL, PHP_EOL;
    var_dump($e->getEnvelope());
}

?>
--EXPECTF--
AMQPEnvelopeException: Orphaned envelope:

object(AMQPEnvelope)#6 (20) {
  ["contentType":"AMQPBasicProperties":private]=>
  string(10) "text/plain"
  ["contentEncoding":"AMQPBasicProperties":private]=>
  NULL
  ["headers":"AMQPBasicProperties":private]=>
  array(0) {
  }
  ["deliveryMode":"AMQPBasicProperties":private]=>
  int(1)
  ["priority":"AMQPBasicProperties":private]=>
  int(0)
  ["correlationId":"AMQPBasicProperties":private]=>
  NULL
  ["replyTo":"AMQPBasicProperties":private]=>
  NULL
  ["expiration":"AMQPBasicProperties":private]=>
  NULL
  ["messageId":"AMQPBasicProperties":private]=>
  NULL
  ["timestamp":"AMQPBasicProperties":private]=>
  int(0)
  ["type":"AMQPBasicProperties":private]=>
  NULL
  ["userId":"AMQPBasicProperties":private]=>
  NULL
  ["appId":"AMQPBasicProperties":private]=>
  NULL
  ["clusterId":"AMQPBasicProperties":private]=>
  NULL
  ["body":"AMQPEnvelope":private]=>
  string(13) "test orphaned"
  ["consumerTag":"AMQPEnvelope":private]=>
  string(31) "amq.ctag-%s"
  ["deliveryTag":"AMQPEnvelope":private]=>
  int(2)
  ["isRedelivery":"AMQPEnvelope":private]=>
  bool(false)
  ["exchangeName":"AMQPEnvelope":private]=>
  string(%d) "ex1-%s"
  ["routingKey":"AMQPEnvelope":private]=>
  string(0) ""
}
