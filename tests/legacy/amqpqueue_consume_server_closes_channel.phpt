--TEST--
AMQPQueue::consume() reports the broker's reason when the broker closes the channel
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
$ch = new AMQPChannel($cnn);

$sibling = new AMQPChannel($cnn);
$q = new AMQPQueue($ch);
$q->setName('test.queue.' . bin2hex(random_bytes(32)));
$q->setFlags(AMQP_AUTODELETE);
$q->declareQueue();
(new AMQPExchange($ch))->publish('message', $q->getName());

try {
    $q->consume(function (AMQPEnvelope $env, AMQPQueue $q) {
        // Acknowledging an unknown delivery tag makes the broker close the channel
        $q->ack($env->getDeliveryTag() + 1000);
    });
} catch (AMQPException $e) {
    echo get_class($e), ": ", $e->getMessage(), "\n";
}
var_dump($ch->isConnected(), $cnn->isConnected(), $sibling->isConnected());
$sibling->qos(0, 3);
?>
==DONE==
--EXPECTF--
AMQP\Exceptions\Exception: Server channel error: 406, message: PRECONDITION_FAILED - unknown delivery tag %d
bool(false)
bool(true)
bool(true)
==DONE==
