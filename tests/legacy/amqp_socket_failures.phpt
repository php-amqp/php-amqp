--TEST--
Socket errors - writing or reading on the connection's socket fails
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (!extension_loaded("sockets")) print "skip sockets extension is not loaded";
elseif (!getenv("PHP_AMQP_HOST")) print "skip PHP_AMQP_HOST environment variable is not set";
?>
--INI--
amqp.deprecate_aliases=0
error_reporting=E_ALL & ~E_DEPRECATED
--FILE--
<?php
function show(string $label, callable $fn, array $sameErrors = [], array $sameClasses = []): void
{
    try {
        $fn();
        echo $label, ': no error', PHP_EOL;
    } catch (AMQPException $e) {
        // 3.0 reports the namespaced names of the aliased classes
        $sameClasses = array_map(static fn (string $c) => (new ReflectionClass($c))->getName(), $sameClasses);
        $class = in_array(get_class($e), $sameClasses, true) ? $sameClasses[0] : get_class($e);
        $message = in_array($e->getMessage(), $sameErrors, true) ? $sameErrors[0] : $e->getMessage();
        echo $label, ': ', $class, ': ', $message, PHP_EOL;
    }
}

// Either error means the socket is unusable. Which one comes first is a race: the broker closes the connection once
// writing is shut down, and librabbitmq checks for incoming data before sending. After shutting down receiving,
// Windows also reports a socket error where other systems see the connection closed.
$socketErrors = ['a socket error occurred', 'connection closed unexpectedly'];

// Receives a message and then shuts down writing (1) or reading (0) on the connection's socket
function prepare(int $how = 1): array
{
    $cnn = new AMQPConnection();
    $cnn->setHost(getenv('PHP_AMQP_HOST'));
    $cnn->connect();

    $ch = new AMQPChannel($cnn);
    $q = new AMQPQueue($ch);
    $q->setFlags(AMQP_EXCLUSIVE);
    $q->declareQueue();
    (new AMQPExchange($ch))->publish('message', $q->getName());
    $envelope = $q->get();

    socket_shutdown(socket_import_stream($cnn->io()->getStream()), $how);

    return [$cnn, $q, $envelope];
}

[$cnn, $q, $envelope] = prepare();
show('ack', fn () => $q->ack($envelope->getDeliveryTag()), $socketErrors);

[$cnn, $q, $envelope] = prepare();
show('nack', fn () => $q->nack($envelope->getDeliveryTag()), $socketErrors);

[$cnn, $q, $envelope] = prepare();
show('reject', fn () => $q->reject($envelope->getDeliveryTag()), $socketErrors);

[$cnn, $q, $envelope] = prepare();
show('sendHeartbeat', fn () => $cnn->io()->sendHeartbeat(), $socketErrors);

[$cnn, $q, $envelope] = prepare();
show('publish', fn () => (new AMQPExchange($q->getChannel()))->publish('message', $q->getName()), $socketErrors);

// If the broker's consume-ok is already buffered, basic.consume succeeds and reading the first delivery fails instead,
// which throws AMQPConnectionException rather than AMQPQueueException
[$cnn, $q, $envelope] = prepare(0);
show(
    'consume',
    fn () => $q->consume(fn () => false),
    $socketErrors,
    [AMQPQueueException::class, AMQPConnectionException::class]
);

[$cnn, $q, $envelope] = prepare(0);
show('waitForConfirm', fn () => $q->getChannel()->waitForConfirm(1), $socketErrors);

[$cnn, $q, $envelope] = prepare(0);
show('waitForBasicReturn', fn () => $q->getChannel()->waitForBasicReturn(1), $socketErrors);
?>
--EXPECT--
ack: AMQP\Exceptions\ConnectionException: a socket error occurred
nack: AMQP\Exceptions\ConnectionException: a socket error occurred
reject: AMQP\Exceptions\ConnectionException: a socket error occurred
sendHeartbeat: AMQP\Exceptions\ConnectionException: a socket error occurred
publish: AMQP\Exceptions\ConnectionException: a socket error occurred
consume: AMQP\Exceptions\QueueException: a socket error occurred
waitForConfirm: AMQP\Exceptions\ConnectionException: a socket error occurred
waitForBasicReturn: AMQP\Exceptions\ConnectionException: a socket error occurred
