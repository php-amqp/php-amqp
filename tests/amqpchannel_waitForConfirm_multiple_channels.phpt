--TEST--
AMQPChannel::waitForConfirm() - confirms for other channels of the same connection are kept for them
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

$publishers = [];
foreach (['a', 'b'] as $name) {
    $ch = new AMQP\Channel($cnn);
    $ch->confirmSelect();

    $ex = new AMQP\Exchange($ch);
    $ex->setName('exchange-' . bin2hex(random_bytes(16)));
    $ex->setType(AMQP\ExchangeType::Fanout);
    $ex->setFlags(AMQP\Flags\AutoDelete::Flag);
    $ex->declareExchange();

    $q = new AMQP\Queue($ch);
    $q->setFlags(AMQP\Flags\Exclusive::Flag);
    $q->declareQueue();
    $q->bind($ex->getName());

    $publishers[$name] = ['channel' => $ch, 'exchange' => $ex, 'confirmed' => 0];
}

$count = 50;

foreach ($publishers as $name => &$publisher) {
    $publisher['channel']->setConfirmCallback(
        function (int $deliveryTag, bool $multiple) use (&$publisher, $count) {
            $publisher['confirmed'] = $deliveryTag;
            return $deliveryTag < $count;
        },
        function (int $deliveryTag) use ($name) {
            echo "Unexpected nack on $name for $deliveryTag", PHP_EOL;
            return false;
        }
    );
}
unset($publisher);

// Interleave publishing so acks for both channels arrive mixed on the socket
for ($i = 0; $i < $count; $i++) {
    $publishers['a']['exchange']->publish('message ' . $i);
    $publishers['b']['exchange']->publish('message ' . $i);
}

foreach ($publishers as $name => $publisher) {
    $publisher['channel']->waitForConfirm(5);
    echo $name, ': ', $publishers[$name]['confirmed'], PHP_EOL;
}

// Nothing left over for either channel
foreach ($publishers as $name => $publisher) {
    try {
        $publisher['channel']->waitForConfirm(0.5);
    } catch (AMQP\Exceptions\Exception $e) {
        echo $name, ': ', get_class($e), ': ', $e->getMessage(), PHP_EOL;
    }
}
?>
--EXPECT--
a: 50
b: 50
a: AMQP\Exceptions\QueueException: Wait timeout exceed
b: AMQP\Exceptions\QueueException: Wait timeout exceed
