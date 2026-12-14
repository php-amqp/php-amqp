--TEST--
AMQPConnection - connection inherited by forked child can not be used there and does not break parent connection
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (!extension_loaded("pcntl")) print "skip pcntl extension is not loaded";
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

$q = new AMQP\Queue($ch);
$q->setName('test_fork_' . microtime(true));
$q->setFlags(AMQP\Flags\Exclusive::Flag);
$q->declareQueue();

$ex = new AMQP\Exchange($ch);
$ex->publish('before fork', $q->getName());

$pid = pcntl_fork();

if ($pid === 0) {
    echo 'child: connection connected: ', var_export($cnn->isConnected(), true), PHP_EOL;
    echo 'child: channel connected: ', var_export($ch->isConnected(), true), PHP_EOL;
    echo 'child: stream: ', var_export($cnn->io()->getStream(), true), PHP_EOL;
    echo 'child: buffered input: ', var_export($cnn->io()->hasBufferedInput(), true), PHP_EOL;

    $calls = [
        'publish' => function () use ($ex, $q) { $ex->publish('from child', $q->getName()); },
        'get' => function () use ($q) { $q->get(); },
        'declare' => function () use ($q) { $q->declareQueue(); },
        'channel' => function () use ($cnn) { new AMQP\Channel($cnn); },
        'qos' => function () use ($ch) { $ch->setPrefetchCount(10); },
        'heartbeat' => function () use ($cnn) { $cnn->io()->sendHeartbeat(); },
    ];

    foreach ($calls as $name => $call) {
        try {
            $call();
            echo "child: {$name}: no exception", PHP_EOL;
        } catch (AMQP\Exceptions\Exception $e) {
            echo "child: {$name}: ", get_class($e), ': ', $e->getMessage(), PHP_EOL;
        }
    }

    // Normal exit runs destructors, they must not close parent connection
    exit(0);
}

pcntl_waitpid($pid, $status);
echo 'child exit code: ', pcntl_wexitstatus($status), PHP_EOL;

echo 'parent: connection connected: ', var_export($cnn->isConnected(), true), PHP_EOL;
echo 'parent: channel connected: ', var_export($ch->isConnected(), true), PHP_EOL;
echo 'parent: stream: ', get_resource_type($cnn->io()->getStream()), PHP_EOL;
echo 'parent: buffered input: ', var_export($cnn->io()->hasBufferedInput(), true), PHP_EOL;
$cnn->io()->sendHeartbeat();

$ex->publish('after fork', $q->getName());

while ($msg = $q->get(AMQP\Flags\AutoAck::Flag)) {
    echo 'parent: got ', $msg->getBody(), PHP_EOL;
}

$q->delete();
$cnn->disconnect();
?>
--EXPECTF--
child: connection connected: false
child: channel connected: false
child: stream: NULL
child: buffered input: false
child: publish: AMQP\Exceptions\ConnectionException: Could not publish to exchange. Connection was opened in process %d and cannot be used in forked process %d.
child: get: AMQP\Exceptions\ConnectionException: Could not get messages from queue. Connection was opened in process %d and cannot be used in forked process %d.
child: declare: AMQP\Exceptions\ConnectionException: Could not declare queue. Connection was opened in process %d and cannot be used in forked process %d.
child: channel: AMQP\Exceptions\ConnectionException: Could not create channel. Connection was opened in process %d and cannot be used in forked process %d.
child: qos: AMQP\Exceptions\ConnectionException: Could not set prefetch count. Connection was opened in process %d and cannot be used in forked process %d.
child: heartbeat: AMQP\Exceptions\ConnectionException: Could not send heartbeat. Connection was opened in process %d and cannot be used in forked process %d.
child exit code: 0
parent: connection connected: true
parent: channel connected: true
parent: stream: stream
parent: buffered input: false
parent: got before fork
parent: got after fork
