--TEST--
AMQPChannel - reference cycles through confirm and return callbacks are collected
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
class Holder
{
    public $channel;

    public function __destruct()
    {
        echo 'Holder destroyed', PHP_EOL;
    }
}

$cnn = new AMQPConnection();
$cnn->setHost(getenv('PHP_AMQP_HOST'));
$cnn->connect();

function createCycle(AMQPConnection $cnn): void
{
    $holder = new Holder();
    $holder->channel = new AMQPChannel($cnn);
    $callback = function () use ($holder) {
        return false;
    };
    $holder->channel->setConfirmCallback($callback, $callback);
    $holder->channel->setReturnCallback($callback);
}

createCycle($cnn);
echo 'Before collection', PHP_EOL;
// PHP before 8.1 does not count collected objects with destructors, the destructor output proves collection
gc_collect_cycles();
echo 'After collection', PHP_EOL;
?>
--EXPECT--
Before collection
Holder destroyed
After collection
