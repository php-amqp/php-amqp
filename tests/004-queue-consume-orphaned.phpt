--TEST--
AMQPQueue - orphaned envelope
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

$channel1 = new AMQP\Channel($cnn);

$ex1 = new AMQP\Exchange($channel1);
$ex1->setName('ex1-' . bin2hex(random_bytes(32)));
$ex1->setType(AMQP\ExchangeType::Fanout);
$ex1->declareExchange();

$q1 = new AMQP\Queue($channel1);
$q1->setName('q1-' . bin2hex(random_bytes(32)));
$q1->declareQueue();
$q1->bind($ex1->getName());

$ex1->publish("test passed");
$ex1->publish("test orphaned");

// With AMQP\Flags\AutoAck::Flag, deliveries buffered after cancel() cannot be requeued and still surface as orphaned
$q1->consume(function (AMQP\Envelope $message, AMQP\Queue $queue) {
    return false;
}, AMQP\Flags\AutoAck::Flag);

$q1->cancel();

$q1 = null;

$q2 = new AMQP\Queue($channel1);
$q2->setName('q1-' . bin2hex(random_bytes(32)));
$q2->declareQueue();
$q2->bind($ex1->getName());


try {
    $q2->consume(function (AMQP\Envelope $message, AMQP\Queue $queue) {
        $queue->ack($message->getDeliveryTag());
        return false;
    });

} catch (AMQP\Exceptions\EnvelopeException $e) {
    echo  get_class($e), ': ', $e->getMessage(), ':', PHP_EOL, PHP_EOL;
    var_dump($e->getEnvelope());
}

?>
--EXPECTF--
AMQP\Exceptions\EnvelopeException: Orphaned envelope:

object(AMQP\Envelope)#8 (20) {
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
  string(13) "test orphaned"
  ["consumerTag":"AMQP\Envelope":private]=>
  string(31) "amq.ctag-%s"
  ["deliveryTag":"AMQP\Envelope":private]=>
  int(2)
  ["isRedelivery":"AMQP\Envelope":private]=>
  bool(false)
  ["exchangeName":"AMQP\Envelope":private]=>
  string(%d) "ex1-%s"
  ["routingKey":"AMQP\Envelope":private]=>
  string(0) ""
}
