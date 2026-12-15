--TEST--
AMQPQueue - nested consumers
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (!getenv("PHP_AMQP_HOST")) print "skip PHP_AMQP_HOST environment variable is not set";
?>
--INI--
auto_prepend_file={PWD}/_legacy_connection.php.inc
--FILE--
<?php

function describe(AMQP\Envelope $message, AMQP\Queue $queue)
{
    return sprintf(
        "%s [%s] %s: %s queue",
        substr($message->getExchangeName(), 0, 3),
        $message->getBody(),
        substr($queue->getName(), 0, 2),
        $message->getConsumerTag() == $queue->getConsumerTag() ? 'valid' : 'not valid'
    );
}

// The broker interleaves deliveries of both channels freely, so collect them and print them in a stable order
function test(AMQP\Channel $channel1)
{
    $deliveries = [];
    $outer = 0;
    $nested = 0;

    $ex1 = new AMQP\Exchange($channel1);
    $ex1->setName('ex1-' . bin2hex(random_bytes(32)));
    $ex1->setType(AMQP\ExchangeType::Fanout);
    $ex1->declareExchange();

    $q1 = new AMQP\Queue($channel1);
    $q1->setName('q1-' . bin2hex(random_bytes(32)));
    $q1->declareQueue();
    $q1->bind($ex1->getName());

    $cnt1 = 4;
    $cnt2 = 4;
    $nested_publish = true;

    for($i=0; $i < $cnt1; $i++) {
        $ex1->publish("message 1 - {$i}");
    }

    $q1->consume(function (\AMQP\Envelope $message, \AMQP\Queue $queue)  use (&$cnt1, &$cnt2, &$nested_publish, &$deliveries, &$outer, &$nested) {

        $queue->ack($message->getDeliveryTag());

        $deliveries[] = describe($message, $queue);
        $outer++;

        $channel2 = new \AMQP\Channel($queue->getConnection());

        $ex2 = new AMQP\Exchange($channel2);
        $ex2->setName('ex2-' . bin2hex(random_bytes(32)));
        $ex2->setType(AMQP\ExchangeType::Fanout);
        $ex2->declareExchange();

        $q2 = new AMQP\Queue($channel2);
        $q2->setName('q2-' . bin2hex(random_bytes(32)));
        $q2->declareQueue();
        $q2->bind($ex2->getName());

        if ($nested_publish) {
            for($i=0; $i < $cnt2; $i++) {
                $ex2->publish("message 2 - {$i}");
            }
            $nested_publish = false;
        }

        $q2->consume(function (AMQP\Envelope $message, AMQP\Queue $queue) use (&$cnt2, &$deliveries, &$nested) {
            $deliveries[] = describe($message, $queue);
            $nested++;
            $queue->ack($message->getDeliveryTag());

            return --$cnt2 > 1;
        });

        return --$cnt1 > 1;
    });

    sort($deliveries);
    echo implode(PHP_EOL, $deliveries), PHP_EOL;
    printf("outer callback: %d, nested callback: %d\n", $outer, $nested);
}

$cnn1 = new AMQPConnection();
$cnn1->setHost(getenv('PHP_AMQP_HOST'));
$cnn1->connect();
$channel1 = new AMQP\Channel($cnn1);
echo 'With default prefetch = 3', PHP_EOL;
test($channel1);

$channel1->close();
$channel1 = null;
$cnn1->disconnect();
$cnn1 = null;

// var_dump($channel1);
$cnn2 = new AMQPConnection();
$cnn2->setHost(getenv('PHP_AMQP_HOST'));
$cnn2->connect();

$channel2 = new AMQP\Channel($cnn2);
$channel2->setPrefetchCount(1);
echo 'With prefetch = 1', PHP_EOL;
test($channel2);



?>
--EXPECT--
With default prefetch = 3
ex1 [message 1 - 0] q1: valid queue
ex1 [message 1 - 1] q1: valid queue
ex1 [message 1 - 2] q1: valid queue
ex1 [message 1 - 3] q1: valid queue
ex2 [message 2 - 0] q2: valid queue
ex2 [message 2 - 1] q2: valid queue
ex2 [message 2 - 2] q2: valid queue
ex2 [message 2 - 3] q2: valid queue
outer callback: 3, nested callback: 5
With prefetch = 1
ex1 [message 1 - 0] q1: valid queue
ex1 [message 1 - 1] q1: valid queue
ex1 [message 1 - 2] q1: valid queue
ex1 [message 1 - 3] q1: valid queue
ex2 [message 2 - 0] q2: valid queue
ex2 [message 2 - 1] q2: valid queue
ex2 [message 2 - 2] q2: valid queue
ex2 [message 2 - 3] q2: valid queue
outer callback: 3, nested callback: 5
