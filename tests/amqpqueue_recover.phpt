--TEST--
AMQPQueue::nack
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

$ex = new AMQP\Exchange($ch);
$ex->setName('testrecover-' . bin2hex(random_bytes(32)));
$ex->setType(AMQP\ExchangeType::Fanout);
$ex->declareExchange();
$exchangeName = $ex->getName();

$q = new AMQP\Queue($ch);
$q->setName('testrecover-' . bin2hex(random_bytes(32)));
$q->declareQueue();
$q->bind($exchangeName);

$ex->publish('message');

function inspectMessage(AMQP\Queue $q) {
    $msg = $q->get();
    echo $msg->getBody(), PHP_EOL;
    echo $msg->isRedelivery() ? 'true' : 'false';
    echo PHP_EOL;
}

inspectMessage($q);
$q->recover();

inspectMessage($q);
$q->recover(true);

inspectMessage($q);

try {
    $q->recover(false);
} catch (AMQP\Exceptions\ConnectionException $e) {
    echo $e->getMessage(), PHP_EOL;
}
--EXPECT--
message
false
message
true
message
true
Server connection error: 540, message: NOT_IMPLEMENTED - requeue=false
