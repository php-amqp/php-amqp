--TEST--
AMQPExchange::bind() - the broker refuses a binding to a missing exchange
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (!getenv("PHP_AMQP_HOST")) print "skip PHP_AMQP_HOST environment variable is not set";
?>
--FILE--
<?php
$cnn = new AMQPConnection();
$cnn->setHost(getenv('PHP_AMQP_HOST'));
$cnn->connect();

foreach (['bind'] as $method) {
    $ex = new AMQPExchange(new AMQPChannel($cnn));
    $ex->setName('exchange-' . bin2hex(random_bytes(8)));
    $ex->setType(AMQP_EX_TYPE_FANOUT);
    $ex->setFlags(AMQP_AUTODELETE);
    $ex->declareExchange();
    try {
        $ex->$method('missing-' . bin2hex(random_bytes(8)), 'key');
    } catch (AMQPException $e) {
        echo $method, ': ', get_class($e), '(', $e->getCode(), '): ', preg_replace('/missing-\w+/', 'missing', $e->getMessage()), PHP_EOL;
    }

    // Auto-delete only applies once an exchange had a binding, so remove it through a channel that is still open
    $cleanup = new AMQPExchange(new AMQPChannel($cnn));
    $cleanup->delete($ex->getName());
}
?>
--EXPECT--
bind: AMQPExchangeException(404): Server channel error: 404, message: NOT_FOUND - no exchange 'missing' in vhost '/'
