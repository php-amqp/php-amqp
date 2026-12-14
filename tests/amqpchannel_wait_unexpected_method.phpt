--TEST--
AMQPChannel::waitForConfirm() and waitForBasicReturn() - invalid timeouts and unexpected methods on the waiting channel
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

$ch = new AMQP\Channel($cnn);

foreach (['waitForConfirm', 'waitForBasicReturn'] as $method) {
    try {
        $ch->$method(-1);
    } catch (AMQP\Exceptions\Exception $e) {
        echo get_class($e), ': ', $e->getMessage(), PHP_EOL;
    }
}

// A delivery is not a confirm, the connection can not be trusted anymore
$q = new AMQP\Queue($ch);
$q->setFlags(AMQP\Flags\Exclusive::Flag);
$q->declareQueue();
$q->consume();
$ex = new AMQP\Exchange($ch);
$ex->publish('message', $q->getName());
try {
    $ch->waitForConfirm(5);
} catch (AMQP\Exceptions\Exception $e) {
    echo get_class($e), ': ', $e->getMessage(), PHP_EOL;
}
var_dump($cnn->isConnected());

// A confirm is not a basic.return
$cnn = new AMQPConnection();
$cnn->setHost(getenv('PHP_AMQP_HOST'));
$cnn->connect();
$ch = new AMQP\Channel($cnn);
$ch->confirmSelect();
$ex = new AMQP\Exchange($ch);
$ex->publish('message', 'no-such-queue-' . bin2hex(random_bytes(8)));
try {
    $ch->waitForBasicReturn(5);
} catch (AMQP\Exceptions\Exception $e) {
    echo get_class($e), ': ', $e->getMessage(), PHP_EOL;
}

// The broker closes the channel while waiting for a basic.return
$cnn = new AMQPConnection();
$cnn->setHost(getenv('PHP_AMQP_HOST'));
$cnn->connect();
$ch = new AMQP\Channel($cnn);
$ex = new AMQP\Exchange($ch);
$exchangeName = 'no-such-exchange-' . bin2hex(random_bytes(8));
$ex->setName($exchangeName);
$ex->publish('message');
try {
    $ch->waitForBasicReturn(5);
} catch (AMQP\Exceptions\Exception $e) {
    echo get_class($e), '(', $e->getCode(), '): ', str_replace($exchangeName, 'no-such-exchange', $e->getMessage()), PHP_EOL;
}
?>
--EXPECT--
AMQP\Exceptions\ChannelException: Timeout must be greater than or equal to zero.
AMQP\Exceptions\ChannelException: Timeout must be greater than or equal to zero.
AMQP\Exceptions\Exception: unexpected method received
bool(false)
AMQP\Exceptions\Exception: unexpected method received
AMQP\Exceptions\QueueException(404): Server channel error: 404, message: NOT_FOUND - no exchange 'no-such-exchange' in vhost '/'
