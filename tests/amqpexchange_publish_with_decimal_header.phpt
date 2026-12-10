--TEST--
AMQPExchange publish with decimal header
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

$ch = new AMQP\Channel($cnn);

$ex = new AMQP\Exchange($ch);
$ex->setName("exchange-" . bin2hex(random_bytes(32)));
$ex->setType(AMQP\ExchangeType::Fanout);
$ex->declareExchange();

$q = new AMQP\Queue($ch);
$q->setName('queue-' . bin2hex(random_bytes(32)));
$q->declareQueue();
$q->bind($ex->getName());

$headers = ['headerName' => new AMQP\Decimal(123, 456)];

$ex->publish('message', 'routing.key', AMQP\PublishFlags::NOPARAM, array('headers' => $headers));

$message =$q->get(AMQP\ConsumeFlags::AUTOACK);
var_dump($message->getHeaders());
var_dump($headers);
echo $message->getHeaders() == $headers ? 'same' : 'differs';
?>


==DONE==
--EXPECTF--
array(1) {
  ["headerName"]=>
  object(AMQP\Decimal)#8 (2) {
    ["exponent":"AMQP\Decimal":private]=>
    int(123)
    ["significand":"AMQP\Decimal":private]=>
    int(456)
  }
}
array(1) {
  ["headerName"]=>
  object(AMQP\Decimal)#6 (2) {
    ["exponent":"AMQP\Decimal":private]=>
    int(123)
    ["significand":"AMQP\Decimal":private]=>
    int(456)
  }
}
same

==DONE==
