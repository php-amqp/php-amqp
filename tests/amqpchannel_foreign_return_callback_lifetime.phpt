--TEST--
A return callback dispatched while waiting on another channel may destroy or replace its own channel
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

$waiter = new AMQP\Channel($cnn);

function publish_unroutable(AMQP\Exchange $ex, string $body) {
    $ex->publish($body, 'unroutable.' . bin2hex(random_bytes(16)), AMQP\Flags\Mandatory::Flag);
}

function wait_on(AMQP\Channel $waiter) {
    try {
        $waiter->waitForBasicReturn(1);
    } catch (AMQP\Exceptions\Exception $e) {
        echo get_class($e), ": ", $e->getMessage(), "\n";
    }
}

echo "owner destroyed in its return callback\n";
$owner = new AMQP\Channel($cnn);
$ex = new AMQP\Exchange($owner);
$owner->setReturnCallback(function ($code, $text, $exchange, $routingKey, $properties, $body) use (&$owner, &$ex) {
    echo "returned: $body\n";
    $owner = null;
    $ex = null;
});
publish_unroutable($ex, 'destroyed');
wait_on($waiter);
var_dump($owner);

echo "owner replaced in its return callback\n";
$owner = new AMQP\Channel($cnn);
$ex = new AMQP\Exchange($owner);
$owner->setReturnCallback(function ($code, $text, $exchange, $routingKey, $properties, $body) use ($cnn, &$owner) {
    echo "returned: $body\n";
    $owner->__construct($cnn);
});
publish_unroutable($ex, 'replaced');
wait_on($waiter);
var_dump($owner->isConnected());

echo "owner destroyed in a throwing return callback\n";
$owner = new AMQP\Channel($cnn);
$ex = new AMQP\Exchange($owner);
$owner->setReturnCallback(function ($code, $text, $exchange, $routingKey, $properties, $body) use (&$owner, &$ex) {
    echo "returned: $body\n";
    $owner = null;
    $ex = null;
    throw new RuntimeException('thrown from the return callback');
});
publish_unroutable($ex, 'thrown');
try {
    $waiter->waitForBasicReturn(1);
} catch (RuntimeException $e) {
    echo get_class($e), ": ", $e->getMessage(), "\n";
}
var_dump($owner);

echo "returns for a live owner are still delivered\n";
$owner = new AMQP\Channel($cnn);
$ex = new AMQP\Exchange($owner);
$owner->setReturnCallback(function ($code, $text, $exchange, $routingKey, $properties, $body) {
    echo "returned: $body\n";
});
publish_unroutable($ex, 'first');
publish_unroutable($ex, 'second');
wait_on($waiter);

var_dump($cnn->isConnected(), $waiter->isConnected());
?>
==DONE==
--EXPECT--
owner destroyed in its return callback
returned: destroyed
AMQP\Exceptions\QueueException: Wait timeout exceed
NULL
owner replaced in its return callback
returned: replaced
AMQP\Exceptions\QueueException: Wait timeout exceed
bool(true)
owner destroyed in a throwing return callback
returned: thrown
RuntimeException: thrown from the return callback
NULL
returns for a live owner are still delivered
returned: first
returned: second
AMQP\Exceptions\QueueException: Wait timeout exceed
bool(true)
bool(true)
==DONE==
