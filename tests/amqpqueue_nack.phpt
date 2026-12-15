--TEST--
AMQPQueue::nack
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (!getenv("PHP_AMQP_HOST")) print "skip PHP_AMQP_HOST environment variable is not set";
?>
--INI--
auto_prepend_file={PWD}/_legacy_connection.php.inc
--FILE--
<?php
ini_set('amqp.auto_ack', false);
$cnn = new AMQPConnection();
$cnn->setHost(getenv('PHP_AMQP_HOST'));
$cnn->connect();

$ch = new AMQP\Channel($cnn);

// Declare a new exchange
$ex = new AMQP\Exchange($ch);
$ex->setName('testnack' . bin2hex(random_bytes(32)));
$ex->setType(AMQP\ExchangeType::Fanout);
$ex->declareExchange();
$exchangeName = $ex->getName();

// Create a new queue
$q = new AMQP\Queue($ch);
$q->setName('testnack' . bin2hex(random_bytes(32)));
$q->declareQueue();
$q->bind($exchangeName, '#');

// Bind it on the exchange to routing.key
// Publish a message to the exchange with a routing key
$ex->publish('message', 'foo');

$env = $q->get(AMQP\Flags\None::Flag);
echo $env->getBody() . PHP_EOL;
echo $env->isRedelivery() ? 'true' : 'false';
echo PHP_EOL;

// send the message back to the queue
$q->nack($env->getDeliveryTag(), AMQP\Flags\Requeue::Flag);

// read again
$env2  = $q->get(AMQP\Flags\None::Flag);
if (false !== $env2) {
    $q->ack($env2->getDeliveryTag(), AMQP\Flags\None::Flag);
    echo $env2->getBody() . PHP_EOL;
    echo $env2->isRedelivery() ? 'true' : 'false';
    echo PHP_EOL;
} else {
    echo "could not read message" . PHP_EOL;
}

$ex->delete();
$q->delete();
--EXPECT--
message
false
message
true
