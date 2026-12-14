--TEST--
AMQPQueue::get headers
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
            'null' => NULL
        )
    )
);

// Read from the queue
$msg = $q->get(AMQP\Flags\AutoAck::Flag);

var_dump($msg->getHeaders());
echo $msg->getHeader('foo') . "\n";
var_dump($msg->getHeader('null'));

$ex->delete();
$q->delete();
?>
--EXPECT--
array(2) {
  ["foo"]=>
  string(3) "bar"
  ["null"]=>
  NULL
}
bar
NULL
