--TEST--
AMQPQueue::consume multiple (no doubles)
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (!getenv("PHP_AMQP_HOST")) print "skip PHP_AMQP_HOST environment variable is not set";
?>
--INI--
auto_prepend_file={PWD}/_legacy_connection.php.inc
--FILE--
<?php
$time = microtime(true);

$cnn = new AMQPConnection();
$cnn->setHost(getenv('PHP_AMQP_HOST'));
$cnn->connect();

$ch = new AMQP\Channel($cnn);

// Create a new queue
$q = new AMQP\Queue($ch);
$q->setName('queue-' . bin2hex(random_bytes(32)));
$q->declareQueue();

var_dump($q->getConsumerTag());
$q->consume();
var_dump($tag1=$q->getConsumerTag());
$q->consume(null, AMQP\Flags\JustConsume::Flag);
var_dump($tag2=$q->getConsumerTag());

echo ($tag1 == $tag2 ? 'equals' : 'differs'), PHP_EOL;


?>
--EXPECTF--
NULL
string(%d) "amq.ctag-%s"
string(%d) "amq.ctag-%s"
equals