--TEST--
AMQPExchange::publish() - publish unroutable mandatory on multiple channels
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (!getenv("PHP_AMQP_HOST")) print "skip PHP_AMQP_HOST environment variable is not set";
elseif (getenv("SKIP_SLOW_TESTS")) print "skip slow test and SKIP_SLOW_TESTS is set";
?>
--INI--
amqp.deprecate_aliases=0
error_reporting=E_ALL & ~E_DEPRECATED
--FILE--
<?php

function exception_error_handler($errno, $errstr, $errfile, $errline)
{
    echo $errstr, PHP_EOL;
}

set_error_handler('exception_error_handler', E_ALL & ~E_DEPRECATED);


$cnn = new AMQPConnection();
$cnn->setHost(getenv('PHP_AMQP_HOST'));
$cnn->connect();


$ch1 = new AMQPChannel($cnn);

try {
    $ch1->waitForBasicReturn(1);
} catch (Exception $e) {
    echo get_class($e), "({$e->getCode()}): ", $e->getMessage() . PHP_EOL;
}

$ch2 = new AMQPChannel($cnn);

try {
    $ch2->waitForBasicReturn(1);
} catch (Exception $e) {
    echo get_class($e), "({$e->getCode()}): ", $e->getMessage() . PHP_EOL;
}


$exchange_name = "exchange-" . bin2hex(random_bytes(32));

$ex1 = new AMQPExchange($ch1);
$ex1->setName($exchange_name);
$ex1->setType(AMQP_EX_TYPE_FANOUT);
$ex1->setFlags(AMQP_AUTODELETE);
$ex1->declareExchange();


$ex2 = new AMQPExchange($ch2);
$ex2->setName($exchange_name);

var_dump($ex2->publish('message 1-2', 'routing.key', AMQP_MANDATORY));
var_dump($ex2->publish('message 2-2', 'routing.key', AMQP_MANDATORY));

// Create a new queue
$q = new AMQPQueue($ch1);
$q->setName('queue-' . bin2hex(random_bytes(32)));
$q->setFlags(AMQP_AUTODELETE);
$q->declareQueue();

$msg = $q->get();
var_dump($msg);


$ch2->setReturnCallback(function ($reply_code, $reply_text, $exchange, $routing_key, $properties, $body) use ($ch2) {
    echo 'Returned on channel ', $ch2->getChannelId(), ': ', $body, PHP_EOL;
});

// Returns for channel 2 read while waiting on channel 1 are handed to channel 2
try {
    $ch1->waitForBasicReturn(1);
} catch (Exception $e) {
    echo get_class($e), "({$e->getCode()}): ", $e->getMessage(), PHP_EOL;
}

echo 'Connection active: ', ($cnn->isConnected() ? 'yes' : 'no');

?>
--EXPECTF--
AMQP\Exceptions\QueueException(0): Wait timeout exceed
AMQP\Exceptions\QueueException(0): Wait timeout exceed
NULL
NULL
NULL
Returned on channel 2: message 1-2
Returned on channel 2: message 2-2
AMQP\Exceptions\QueueException(0): Wait timeout exceed
Connection active: yes
