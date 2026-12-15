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

$name = "exchange-" . bin2hex(random_bytes(32));

$ex = new AMQP\Exchange(new AMQP\Channel($cnn));
$ex->setName($name);
$ex->setType(AMQP\ExchangeType::Fanout);
$ex->declareExchange();

$ex2 = new AMQP\Exchange(new AMQP\Channel($cnn));
$ex2->setName($name);
$ex2->setType(AMQP\ExchangeType::Direct);

try {
    $ex2->declareExchange();
} catch (AMQP\Exceptions\ExchangeException $e) {
    echo get_class($e) . "\n";
    try {
        $ex2->delete();
    } catch (AMQP\Exceptions\ChannelException $e) {
        echo get_class($e) . "\n";
    }
}
?>
=DONE=
--EXPECT--
AMQP\Exceptions\ExchangeException
AMQP\Exceptions\ChannelException
=DONE=