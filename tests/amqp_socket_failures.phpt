--TEST--
Socket errors - writing or reading on the connection's socket fails
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (!extension_loaded("sockets")) print "skip sockets extension is not loaded";
elseif (!getenv("PHP_AMQP_HOST")) print "skip PHP_AMQP_HOST environment variable is not set";
?>
--FILE--
<?php
function show(string $label, callable $fn): void
{
    try {
        $fn();
        echo $label, ': no error', PHP_EOL;
    } catch (AMQPException $e) {
        echo $label, ': ', get_class($e), ': ', $e->getMessage(), PHP_EOL;
    }
}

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
show('ack', fn () => $q->ack($envelope->getDeliveryTag()));

[$cnn, $q, $envelope] = prepare();
show('nack', fn () => $q->nack($envelope->getDeliveryTag()));

[$cnn, $q, $envelope] = prepare();
show('reject', fn () => $q->reject($envelope->getDeliveryTag()));

[$cnn, $q, $envelope] = prepare();
show('sendHeartbeat', fn () => $cnn->io()->sendHeartbeat());

[$cnn, $q, $envelope] = prepare();
show('publish', fn () => (new AMQPExchange($q->getChannel()))->publish('message', $q->getName()));

[$cnn, $q, $envelope] = prepare(0);
show('consume', fn () => $q->consume(fn () => false));

[$cnn, $q, $envelope] = prepare(0);
show('waitForConfirm', fn () => $q->getChannel()->waitForConfirm(1));

[$cnn, $q, $envelope] = prepare(0);
show('waitForBasicReturn', fn () => $q->getChannel()->waitForBasicReturn(1));
?>
--EXPECT--
ack: AMQPConnectionException: a socket error occurred
nack: AMQPConnectionException: a socket error occurred
reject: AMQPConnectionException: a socket error occurred
sendHeartbeat: AMQPConnectionException: a socket error occurred
publish: AMQPConnectionException: a socket error occurred
consume: AMQPQueueException: connection closed unexpectedly
waitForConfirm: AMQPConnectionException: connection closed unexpectedly
waitForBasicReturn: AMQPConnectionException: connection closed unexpectedly
