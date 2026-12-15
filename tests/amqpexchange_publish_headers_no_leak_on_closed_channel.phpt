--TEST--
AMQPExchange::publish() - headers table is not built (nor leaked) when the channel is unavailable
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

$channel = new AMQP\Channel($cnn);

$exchange = new AMQP\Exchange($channel);
$exchange->setType(AMQP\ExchangeType::Direct);
$exchange->setName('');

$cnn->disconnect();

try {
    $exchange->publish('body', 'rk', AMQP\Flags\None::Flag, ['headers' => ['x-foo' => str_repeat('A', 4096)]]);
    echo "no exception\n";
} catch (AMQP\Exceptions\ChannelException $e) {
    echo get_class($e), ': ', $e->getMessage(), "\n";
}
?>
--EXPECT--
AMQP\Exceptions\ChannelException: Could not publish to exchange. No channel available.
