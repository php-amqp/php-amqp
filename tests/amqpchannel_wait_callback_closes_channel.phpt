--TEST--
Closing the channel or connection from within a callback does not crash waitForConfirm() or waitForBasicReturn()
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (!getenv("PHP_AMQP_HOST")) print "skip PHP_AMQP_HOST environment variable is not set";
?>
--INI--
auto_prepend_file={PWD}/_legacy_connection.php.inc
--FILE--
<?php
function connect() {
    $cnn = new AMQPConnection();
    $cnn->setHost(getenv('PHP_AMQP_HOST'));
    $cnn->connect();
    return $cnn;
}

echo "waitForConfirm, channel closed in ack callback\n";
$cnn = connect();
$ch = new AMQP\Channel($cnn);
$ch->confirmSelect();
$ex = new AMQP\Exchange($ch);
$ch->setConfirmCallback(function () use ($ch) { $ch->close(); });
$ex->publish('message', 'routing.key');
try {
    $ch->waitForConfirm(1);
} catch (AMQP\Exceptions\Exception $e) {
    echo get_class($e), ": ", $e->getMessage(), "\n";
}

echo "waitForBasicReturn, connection disconnected in return callback\n";
$cnn = connect();
$ch = new AMQP\Channel($cnn);
$ex = new AMQP\Exchange($ch);
$ch->setReturnCallback(function () use ($cnn) { $cnn->disconnect(); });
$ex->publish('message', 'unroutable.' . bin2hex(random_bytes(16)), AMQP\Flags\Mandatory::Flag);
try {
    $ch->waitForBasicReturn(1);
} catch (AMQP\Exceptions\Exception $e) {
    echo get_class($e), ": ", $e->getMessage(), "\n";
}

?>
==DONE==
--EXPECT--
waitForConfirm, channel closed in ack callback
AMQP\Exceptions\ChannelException: Could not wait for confirm methods. No channel available.
waitForBasicReturn, connection disconnected in return callback
AMQP\Exceptions\ChannelException: Could not wait for basic.return method. No channel available.
==DONE==
