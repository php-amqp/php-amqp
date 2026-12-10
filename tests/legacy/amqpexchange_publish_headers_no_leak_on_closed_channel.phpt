--TEST--
AMQPExchange::publish() - headers table is not built (nor leaked) when the channel is unavailable
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (!getenv("PHP_AMQP_HOST")) print "skip PHP_AMQP_HOST environment variable is not set";
?>
--INI--
amqp.deprecate_aliases=0
error_reporting=E_ALL & ~E_DEPRECATED
--FILE--
<?php
$cnn = new AMQPConnection();
$cnn->setHost(getenv('PHP_AMQP_HOST'));
$cnn->connect();

$channel = new AMQPChannel($cnn);

$exchange = new AMQPExchange($channel);
$exchange->setType(AMQP_EX_TYPE_DIRECT);
$exchange->setName('');

$cnn->disconnect();

try {
    $exchange->publish('body', 'rk', AMQP_NOPARAM, ['headers' => ['x-foo' => str_repeat('A', 4096)]]);
    echo "no exception\n";
} catch (AMQPChannelException $e) {
    echo get_class($e), ': ', $e->getMessage(), "\n";
}
?>
--EXPECT--
AMQP\Exceptions\ChannelException: Could not publish to exchange. No channel available.
