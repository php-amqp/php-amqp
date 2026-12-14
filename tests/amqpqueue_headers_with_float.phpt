--TEST--
AMQPQueue::get headers with float values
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
$ex->setName('exchange' . bin2hex(random_bytes(32)));
$ex->setType(AMQP\ExchangeType::Topic);
$ex->declareExchange();
$q = new AMQP\Queue($ch);
$q->setName('queue1' . bin2hex(random_bytes(32)));
$q->declareQueue();
$q->bind($ex->getName(), '#');


// publish a message:
$ex->publish(
    'body', 'routing.1', AMQP\Flags\None::Flag, array(
        'headers' => array(
            'foo' => 'bar',
            'positive' => 2.3,
            'negative' => -1022.123456789,
            'scientific' => 10E2,
            'scientific_big' => 10E23,
        )
    )
);

// Read from the queue
$msg = $q->get(AMQP\Flags\AutoAck::Flag);

$headers = $msg->getHeaders();
ksort($headers);
var_dump($headers);
echo $msg->getHeader('foo') . "\n";
var_dump($msg->hasHeader('positive'), $msg->getHeader('positive'));
var_dump($msg->hasHeader('negative'), $msg->getHeader('negative'));
var_dump($msg->hasHeader('scientific'), $msg->getHeader('scientific'));
var_dump($msg->hasHeader('scientific_big'), $msg->getHeader('scientific_big'));

$ex->delete();
$q->delete();
?>
--EXPECT--
array(5) {
  ["foo"]=>
  string(3) "bar"
  ["negative"]=>
  float(-1022.123456789)
  ["positive"]=>
  float(2.3)
  ["scientific"]=>
  float(1000)
  ["scientific_big"]=>
  float(1.0E+24)
}
bar
bool(true)
float(2.3)
bool(true)
float(-1022.123456789)
bool(true)
float(1000)
bool(true)
float(1.0E+24)
