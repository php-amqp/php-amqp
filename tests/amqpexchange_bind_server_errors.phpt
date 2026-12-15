--TEST--
AMQPExchange::bind() - the broker refuses a binding to a missing exchange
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

foreach (['bind'] as $method) {
    $ex = new AMQP\Exchange(new AMQP\Channel($cnn));
    $ex->setName('exchange-' . bin2hex(random_bytes(8)));
    $ex->setType(AMQP\ExchangeType::Fanout->value);
    $ex->setFlags(AMQP\Flags\AutoDelete::Flag);
    $ex->declareExchange();
    try {
        $missing = 'missing-' . bin2hex(random_bytes(8));
        $ex->$method($missing, 'key');
    } catch (AMQP\Exceptions\Exception $e) {
        echo $method, ': ', get_class($e), '(', $e->getCode(), '): ', str_replace($missing, 'missing', $e->getMessage()), PHP_EOL;
    }

    // Auto-delete only applies once an exchange had a binding, so remove it through a channel that is still open
    $cleanup = new AMQP\Exchange(new AMQP\Channel($cnn));
    $cleanup->delete($ex->getName());
}
?>
--EXPECT--
bind: AMQP\Exceptions\ExchangeException(404): Server channel error: 404, message: NOT_FOUND - no exchange 'missing' in vhost '/'
