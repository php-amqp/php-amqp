--TEST--
AMQPQueue::consume multiple
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (!getenv("PHP_AMQP_HOST")) print "skip PHP_AMQP_HOST environment variable is not set";
?>
--INI--
auto_prepend_file={PWD}/_legacy_connection.php.inc
--FILE--
<?php
$id = bin2hex(random_bytes(32));

$cnn = new AMQPConnection();
$cnn->setHost(getenv('PHP_AMQP_HOST'));
$cnn->connect();

$ch = new AMQP\Channel($cnn);
$ch2 = new AMQP\Channel($cnn);
$ch3 = new AMQP\Channel($cnn);

// Declare a new exchange
$ex = new AMQP\Exchange($ch);
$ex->setName('exchange-' . $id);
$ex->setType(AMQP\ExchangeType::Topic);
$ex->declareExchange();

// Create and bind queues
$q1 = new AMQP\Queue($ch);
$q1->setName('queue-one-' . $id);
$q1->declareQueue();
$q1->bind($ex->getName(), 'routing.one');

$q2 = new AMQP\Queue($ch2);
$q2->setName('queue-two-' . $id);
$q2->declareQueue();
$q2->bind($ex->getName(), 'routing.two');

$q3 = new AMQP\Queue($ch3);
$q3->setName('queue-three-' . $id);
$q3->declareQueue();
$q3->bind($ex->getName(), 'routing.three');


// Publish a message to the exchange with a routing key
$ex->publish('message1', 'routing.one');
$ex->publish('message2', 'routing.two');
$ex->publish('message3', 'routing.three');

$count = 0;

function consumeThings(AMQP\Envelope $message, AMQP\Queue $queue)
{
    global $count;

    echo "Message: {$message->getBody()}, routing key: {$message->getRoutingKey()}, consumer tag: {$message->getConsumerTag()}\n";
    echo "Queue: {$queue->getName()}, consumer tag: {$queue->getConsumerTag()}\n";
    echo "Queue and message consumer tag ", ($queue->getConsumerTag() == $message->getConsumerTag() ? 'matches' : 'do not match'), "\n";
    echo PHP_EOL;

    $count++;

    $queue->ack($message->getDeliveryTag());

    if ($count >= 2) {
        return false;
    }

    return true;
}

$q1->consume();
$q2->consume('consumeThings');

// This is important!
$q1->cancel();
$q2->cancel();

?>
--EXPECTF--
Message: message1, routing key: routing.one, consumer tag: amq.ctag-%s
Queue: queue-one-%s, consumer tag: amq.ctag-%s
Queue and message consumer tag matches

Message: message2, routing key: routing.two, consumer tag: amq.ctag-%s
Queue: queue-two-%s, consumer tag: amq.ctag-%s
Queue and message consumer tag matches
