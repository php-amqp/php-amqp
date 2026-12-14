--TEST--
AMQPExchange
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

echo 'Channel id: ', $ch->getChannelId(), PHP_EOL;

$exchangge_name = "exchange-" . bin2hex(random_bytes(32));

$ex = new AMQP\Exchange($ch);
$ex->setName($exchangge_name);
$ex->setType(AMQP\ExchangeType::Fanout);
echo "Exchange declared: ", var_export($ex->declareExchange(), true), PHP_EOL;

try {
    $ex = new AMQP\Exchange($ch);
    $ex->setName($exchangge_name);
    $ex->setType(AMQP\ExchangeType::Topic);
    $ex->declareExchange();
    echo 'exchange ', $ex->getName(), ' declared', PHP_EOL;
} catch (AMQP\Exceptions\Exception $e) {
    echo get_class($e), "({$e->getCode()}): ", $e->getMessage(), PHP_EOL;
}

echo "Channel connected: ", $ch->isConnected() ? "true" : "false", PHP_EOL;
echo "Connection connected: ", $cnn->isConnected() ? "true" : "false", PHP_EOL;

try {
    $ex = new AMQP\Exchange($ch);
    echo "New exchange class created", PHP_EOL;
} catch (AMQP\Exceptions\Exception $e) {
    echo get_class($e), "({$e->getCode()}): ", $e->getMessage(), PHP_EOL;
}
?>
--EXPECTF--
Channel id: 1
Exchange declared: NULL
AMQP\Exceptions\ExchangeException(406): Server channel error: 406, message: PRECONDITION_FAILED - %s exchange 'exchange-%s' in vhost '/'%s
Channel connected: false
Connection connected: true
AMQP\Exceptions\ChannelException(0): Could not create exchange. No channel available.