--TEST--
#147 Segfault when catchable fatal error happens in consumer
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (!getenv("PHP_AMQP_HOST")) print "skip PHP_AMQP_HOST environment variable is not set";
?>
--INI--
auto_prepend_file={PWD}/_legacy_connection.php.inc
--FILE--
<?php

// Register error handler to be able to catch the error
// as it's not catchable with try/catch before PHP 7.4
// see https://github.com/php/php-src/pull/3887
function exception_error_handler($severity, $message, $file, $line) {
    echo $message;
    exit;
}
$time = microtime(true);

$cnn = new AMQPConnection();
set_error_handler("exception_error_handler");
$cnn->setHost(getenv('PHP_AMQP_HOST'));
$cnn->connect();

$channel = new AMQP\Channel($cnn);
$channel->setPrefetchCount(2);

$exchange = new AMQP\Exchange($channel);
$exchange->setType(AMQP\ExchangeType::Topic);
$exchange->setName('test_' . $time);
$exchange->setFlags(AMQP\Flags\AutoDelete::Flag);
$exchange->declareExchange();

$queue = new AMQP\Queue($channel);
$queue->setName('test_' . $time);
$queue->declareQueue();

$queue->bind($exchange->getName(), 'test');

$exchange->publish('test message', 'test');

echo 'start'.PHP_EOL;
try {
    $queue->consume(function(AMQP\Envelope $e) use (&$consume) {
        echo 'consuming'.PHP_EOL;
        $e . 'should fail';

        return false;
    });
} catch (Throwable $ex) {
    // Exception is only thrown as of PHP 7.4
    echo $ex->getMessage();
    exit;
}

echo 'done', PHP_EOL;


?>
--EXPECTF--
start
consuming
Object of class %s could not be converted to string