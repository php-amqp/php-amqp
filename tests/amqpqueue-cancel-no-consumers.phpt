--TEST--
AMQPQueue - orphaned envelope
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (!getenv("PHP_AMQP_HOST")) print "skip PHP_AMQP_HOST environment variable is not set";
--INI--
auto_prepend_file={PWD}/_legacy_connection.php.inc
--FILE--
<?php
///** @var \Enqueue\AmqpExt\AmqpContext context */
//$context = $this->createContext();

$cnn = new AMQPConnection();
$cnn->setHost(getenv('PHP_AMQP_HOST'));
$cnn->connect();

$extChannel = new AMQP\Channel($cnn);
$extChannel->qos(0, 3);

$microtime = microtime('true');
$queue_name = 'queue-test-.' . $microtime;
$exchange_name = 'exchnage-test-.' . $microtime;


$queue_1 = new \AMQP\Queue($extChannel);
$queue_1->setName($queue_name);
$queue_1->declareQueue();
var_dump($queue_1->purge());

$exchange = new \AMQP\Exchange($extChannel);
$exchange->setType(AMQP\ExchangeType::Direct);
$exchange->setName($exchange_name);
$exchange->declareExchange();

$exchange->publish( 'test message', $queue_name, AMQP\Flags\None::Flag, []);

$queue_2 = new \AMQP\Queue($extChannel);
$queue_2->setName($queue_name);
$queue_2->consume(null, AMQP\Flags\None::Flag, '');

$consumer_tag = $queue_2->getConsumerTag();

$queue_1->cancel($consumer_tag);

echo "Canceled", PHP_EOL;
--EXPECTF--
int(0)
Canceled
