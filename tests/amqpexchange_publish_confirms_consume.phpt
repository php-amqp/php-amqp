--TEST--
AMQPExchange::publish() - publish in conform mode and handle conforms with AMQPQueue::consume() method
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (!getenv("PHP_AMQP_HOST")) print "skip PHP_AMQP_HOST environment variable is not set";
elseif (getenv("SKIP_SLOW_TESTS")) print "skip slow test and SKIP_SLOW_TESTS is set";
?>
--INI--
auto_prepend_file={PWD}/_legacy_connection.php.inc
--FILE--
<?php

function exception_error_handler($errno, $errstr, $errfile, $errline)
{
    echo $errstr, PHP_EOL;
}

$cnn = new AMQPConnection();
set_error_handler('exception_error_handler');
$cnn->setHost(getenv('PHP_AMQP_HOST'));
$cnn->setReadTimeout(2);

$cnn->connect();
$ch = new AMQP\Channel($cnn);
$ch->confirmSelect();

$ex = new AMQP\Exchange($ch);
$ex->setName("exchange-" . bin2hex(random_bytes(32)));
$ex->setType(AMQP\ExchangeType::Fanout);
$ex->setFlags(AMQP\Flags\AutoDelete::Flag);
$ex->declareExchange();

var_dump($ex->publish('message 1', 'routing.key', AMQP\Flags\Mandatory::Flag));

// Create a new queue
$q = new AMQP\Queue($ch);
$q->setName('queue-' . bin2hex(random_bytes(32)));
$q->setFlags(AMQP\Flags\AutoDelete::Flag);
$q->declareQueue();

$msg = $q->get();
var_dump($msg);

try {
    $q->consume(function() use ($q) {
        echo 'Message returned', PHP_EOL;
        var_dump(func_get_args());
        return false;
    });
} catch(Exception $e) {
    echo get_class($e), "({$e->getCode()}): ", $e->getMessage(). PHP_EOL;
}

var_dump($ex->publish('message 2', 'routing.key', AMQP\Flags\Mandatory::Flag));

/* callback(int $reply_code, string $reply_text, string $exchange, string $routing_key, AMQPBasicProperties $properties, string $body); */
$ch->setReturnCallback(function ($reply_code, $reply_text, $exchange, $routing_key, AMQP\BasicProperties $properties, $body) {
    echo 'Message returned: ', $reply_text, ', message body:', $body, PHP_EOL;
});

$cnt = 1;
$ch->setConfirmCallback(function ($delivery_tag, $multiple) use(&$cnt) {
    echo 'Message acked', PHP_EOL;
    var_dump(func_get_args());
    return --$cnt > 0;
}, function ($delivery_tag, $multiple, $requeue) {
    echo 'Message nacked', PHP_EOL;
    var_dump(func_get_args());
    return false;
});

try {
    $q->consume(function() use ($q) {
        echo 'Received message', PHP_EOL;
        var_dump(func_get_args());
        return false;
    });
} catch(Exception $e) {
    echo get_class($e), "({$e->getCode()}): ", $e->getMessage(). PHP_EOL;
}


$q->delete();
$ex->delete();
?>
--EXPECT--
NULL
NULL
Unhandled basic.return method from server received. Use AMQP\Channel::setReturnCallback() to process it.
Unhandled basic.ack method from server received. Use AMQP\Channel::setConfirmCallback() to process it.
AMQP\Exceptions\QueueException(0): Consumer timeout exceed
NULL
Message returned: NO_ROUTE, message body:message 2
Message acked
array(2) {
  [0]=>
  int(2)
  [1]=>
  bool(false)
}
AMQP\Exceptions\QueueException(0): Consumer timeout exceed
