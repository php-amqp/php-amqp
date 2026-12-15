--TEST--
Legacy class aliases work in imports, type declarations and catches without deprecations
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
?>
--FILE--
<?php
namespace App;

use AMQPDecimal as Decimal;
use AMQPValue;
use AMQPQueueException as QueueError;
use AMQPQueue as LegacyQueue;

function identity(AMQPValue $value): \AMQPDecimal {
    return $value;
}

// Referring to a legacy class does not run its constructor.
function unused(LegacyQueue $queue): \AMQPExchange {
    return new \AMQPExchange($queue->getChannel());
}

$value = new Decimal(1, 2);
var_dump($value instanceof \AMQP\Values\Decimal, identity($value) === $value);
var_dump(identity(new \AMQP\Values\Decimal(1, 2)) instanceof Decimal);
var_dump(class_exists(\AMQPConnection::class), class_exists(LegacyQueue::class));

try {
    throw new \AMQP\Exceptions\QueueException('caught');
} catch (QueueError $e) {
    echo $e->getMessage(), PHP_EOL;
}
?>
--EXPECT--
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
caught
