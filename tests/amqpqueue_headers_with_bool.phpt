--TEST--
AMQPQueue::get headers with bool values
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
            'true' => true,
            'false' => false,
        )
    )
);

// Read from the queue
$msg = $q->get(AMQP\Flags\AutoAck::Flag);

$headers = $msg->getHeaders();
ksort($headers);
var_dump($headers);
echo $msg->getHeader('foo') . "\n";
var_dump($msg->hasHeader('true'), $msg->getHeader('true'));
var_dump($msg->hasHeader('false'), $msg->getHeader('false'));

$ex->delete();
$q->delete();
?>
--EXPECT--
array(3) {
  ["false"]=>
  bool(false)
  ["foo"]=>
  string(3) "bar"
  ["true"]=>
  bool(true)
}
bar
bool(true)
bool(true)
bool(true)
bool(false)
