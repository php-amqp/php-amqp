--TEST--
AMQPExchange::publish() - publish unroutable with mandatory flag and handle them with AMQPQueue::consume() method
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
$cnn->setReadTimeout(2);

$cnn->connect();

$ch = new AMQPChannel($cnn);

$ex = new AMQPExchange($ch);
$ex->setName("exchange-" . bin2hex(random_bytes(32)));
$ex->setType(AMQP_EX_TYPE_FANOUT);
$ex->setFlags(AMQP_AUTODELETE);
$ex->declareExchange();

var_dump($ex->publish('message 1', 'routing.key', AMQP_MANDATORY));

// Create a new queue
$q = new AMQPQueue($ch);
$q->setName('queue-' . bin2hex(random_bytes(32)));
$q->setFlags(AMQP_AUTODELETE);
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

var_dump($ex->publish('message 2', 'routing.key', AMQP_MANDATORY));

/* callback(int $reply_code, string $reply_text, string $exchange, string $routing_key, AMQPBasicProperties $properties, string $body); */
$ch->setReturnCallback(function ($reply_code, $reply_text, $exchange, $routing_key, AMQPBasicProperties $properties, $body) {
    echo 'Message returned', PHP_EOL;
    var_dump(func_get_args());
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
--EXPECTF--
NULL
NULL
Unhandled basic.return method from server received. Use AMQP\Channel::setReturnCallback() to process it.
AMQP\Exceptions\QueueException(0): Consumer timeout exceed
NULL
Message returned
array(6) {
  [0]=>
  int(312)
  [1]=>
  string(8) "NO_ROUTE"
  [2]=>
  string(%d) "exchange-%s"
  [3]=>
  string(11) "routing.key"
  [4]=>
  object(AMQP\BasicProperties)#9 (14) {
    ["contentType":"AMQP\BasicProperties":private]=>
    string(10) "text/plain"
    ["contentEncoding":"AMQP\BasicProperties":private]=>
    NULL
    ["headers":"AMQP\BasicProperties":private]=>
    array(0) {
    }
    ["deliveryMode":"AMQP\BasicProperties":private]=>
    int(1)
    ["priority":"AMQP\BasicProperties":private]=>
    int(0)
    ["correlationId":"AMQP\BasicProperties":private]=>
    NULL
    ["replyTo":"AMQP\BasicProperties":private]=>
    NULL
    ["expiration":"AMQP\BasicProperties":private]=>
    NULL
    ["messageId":"AMQP\BasicProperties":private]=>
    NULL
    ["timestamp":"AMQP\BasicProperties":private]=>
    int(0)
    ["type":"AMQP\BasicProperties":private]=>
    NULL
    ["userId":"AMQP\BasicProperties":private]=>
    NULL
    ["appId":"AMQP\BasicProperties":private]=>
    NULL
    ["clusterId":"AMQP\BasicProperties":private]=>
    NULL
  }
  [5]=>
  string(9) "message 2"
}
AMQP\Exceptions\QueueException(0): Consumer timeout exceed
