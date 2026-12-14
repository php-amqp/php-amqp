--TEST--
A caught AMQP error in a confirm callback leaves the outer result and exception intact
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (!getenv("PHP_AMQP_HOST")) print "skip PHP_AMQP_HOST environment variable is not set";
?>
--FILE--
<?php
use AMQP\{Channel, ConnectionInfo, ConnectionPool, Exchange, Queue};
use AMQP\Exceptions\{ChannelException, QueueException};

$pool = new ConnectionPool();
$connection = $pool->connect(ConnectionInfo::create(['host' => getenv('PHP_AMQP_HOST')]));
$channel = new Channel($connection);
$channel->confirmSelect();
$exchange = new Exchange($channel);
$missing = 'missing-' . bin2hex(random_bytes(12));
$callbackError = new RuntimeException('from callback');

foreach (['stop', 'throw', 'fail'] as $action) {
    $nested = new Channel($connection);
    $queue = new Queue($nested);
    $queue->setName($missing);
    $channel->setConfirmCallback(function () use ($queue, $missing, $action, $channel, $callbackError) {
        try {
            $queue->purge();
        } catch (QueueException $e) {
            echo get_class($e), '(', $e->getCode(), '): ', str_replace($missing, 'missing', $e->getMessage()), PHP_EOL;
        }

        if ($action === 'throw') {
            throw $callbackError;
        }
        if ($action === 'fail') {
            // An unknown delivery tag closes the waiting channel with a different broker error.
            (new Queue($channel))->ack(42);
            return true;
        }
        return false;
    });

    $exchange->publish('message', $missing);
    try {
        $channel->waitForConfirm(3);
        echo "confirmed\n";
    } catch (RuntimeException $e) {
        var_dump($e === $callbackError);
    } catch (ChannelException $e) {
        echo get_class($e), '(', $e->getCode(), '): ', $e->getMessage(), PHP_EOL;
    }
    var_dump($nested->isConnected(), $channel->isConnected());
}
var_dump($connection->isConnected());
?>
--EXPECT--
AMQP\Exceptions\QueueException(404): Server channel error: 404, message: NOT_FOUND - no queue 'missing' in vhost '/'
confirmed
bool(false)
bool(true)
AMQP\Exceptions\QueueException(404): Server channel error: 404, message: NOT_FOUND - no queue 'missing' in vhost '/'
bool(true)
bool(false)
bool(true)
AMQP\Exceptions\QueueException(404): Server channel error: 404, message: NOT_FOUND - no queue 'missing' in vhost '/'
AMQP\Exceptions\ChannelException(406): Server channel error: 406, message: PRECONDITION_FAILED - unknown delivery tag 42
bool(false)
bool(false)
bool(true)
