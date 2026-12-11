--TEST--
AMQPQueue::consume() - publishing with confirms on other channels of the same connection
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (!getenv("PHP_AMQP_HOST")) print "skip PHP_AMQP_HOST environment variable is not set";
?>
--INI--
amqp.deprecate_aliases=0
error_reporting=E_ALL & ~E_DEPRECATED
--FILE--
<?php
$cnn = new AMQPConnection();
$cnn->setHost(getenv('PHP_AMQP_HOST'));
$cnn->setReadTimeout(5);
$cnn->connect();

function declareQueue(AMQPChannel $ch): array {
    $ex = new AMQPExchange($ch);
    $ex->setName('exchange-' . bin2hex(random_bytes(16)));
    $ex->setType(AMQP_EX_TYPE_FANOUT);
    $ex->setFlags(AMQP_AUTODELETE);
    $ex->declareExchange();

    $q = new AMQPQueue($ch);
    $q->setFlags(AMQP_EXCLUSIVE);
    $q->declareQueue();
    $q->bind($ex->getName());

    return [$ex, $q];
}

$consumeChannel = new AMQPChannel($cnn);
$consumeChannel->confirmSelect();
$consumeChannel->setPrefetchCount(1);
[$consumeExchange, $consumeQueue] = declareQueue($consumeChannel);

$publishers = [];
foreach (['a', 'b'] as $name) {
    $ch = new AMQPChannel($cnn);
    $ch->confirmSelect();
    [$ex] = declareQueue($ch);
    $publishers[$name] = ['channel' => $ch, 'exchange' => $ex, 'published' => 0];
}

foreach ($publishers as $name => &$publisher) {
    $publisher['channel']->setConfirmCallback(function (int $deliveryTag) use (&$publisher) {
        return $deliveryTag < $publisher['published'];
    });
}
unset($publisher);

$consumeChannel->setConfirmCallback(function (int $deliveryTag) {
    return $deliveryTag < 3;
});
for ($i = 0; $i < 3; $i++) {
    $consumeExchange->publish('job ' . $i);
}
$consumeChannel->waitForConfirm(5);

$handled = 0;
$consumeQueue->consume(function (AMQPEnvelope $envelope, AMQPQueue $queue) use (&$publishers, &$handled) {
    foreach ($publishers as $name => &$publisher) {
        for ($i = 0; $i < 20; $i++) {
            $publisher['exchange']->publish($envelope->getBody() . ' ' . $i);
            $publisher['published']++;
        }
    }
    unset($publisher);

    foreach ($publishers as $publisher) {
        $publisher['channel']->waitForConfirm(5);
    }

    $queue->ack($envelope->getDeliveryTag());
    echo 'Handled ', $envelope->getBody(), PHP_EOL;

    return ++$handled < 3;
});

foreach ($publishers as $name => $publisher) {
    echo $name, ': ', $publisher['published'], PHP_EOL;
}
?>
--EXPECT--
Handled job 0
Handled job 1
Handled job 2
a: 60
b: 60
