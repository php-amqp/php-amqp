--TEST--
AMQPChannel::__construct() - prefetch sizes from INI settings that the broker does not implement
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (!getenv("PHP_AMQP_HOST")) print "skip PHP_AMQP_HOST environment variable is not set";
?>
--INI--
auto_prepend_file={PWD}/_legacy_connection.php.inc
--FILE--
<?php
foreach (['amqp.prefetch_size', 'amqp.global_prefetch_size'] as $setting) {
    ini_set($setting, 1024);

    $cnn = new AMQPConnection();
    $cnn->setHost(getenv('PHP_AMQP_HOST'));
    $cnn->connect();
    try {
        new AMQP\Channel($cnn);
    } catch (AMQP\Exceptions\Exception $e) {
        echo $setting, ': ', get_class($e), '(', $e->getCode(), '): ', $e->getMessage(), PHP_EOL;
    }
    var_dump($cnn->isConnected());

    ini_restore($setting);
}
?>
--EXPECT--
amqp.prefetch_size: AMQP\Exceptions\ConnectionException(540): Server connection error: 540, message: NOT_IMPLEMENTED - prefetch_size!=0 (1024)
bool(false)
amqp.global_prefetch_size: AMQP\Exceptions\ConnectionException(540): Server connection error: 540, message: NOT_IMPLEMENTED - prefetch_size!=0 (1024)
bool(false)
