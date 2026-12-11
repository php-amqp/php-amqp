--TEST--
Publish preserves a property conversion exception and leaves the queue empty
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
$cnn = new AMQPConnection(['host' => getenv('PHP_AMQP_HOST')]);
$cnn->connect();
$ch = new AMQPChannel($cnn);
$q = new AMQPQueue($ch);
$q->setFlags(AMQP_EXCLUSIVE | AMQP_AUTODELETE);
$q->declareQueue();
$ex = new AMQPExchange($ch);
try {
    $ex->publish('body', $q->getName(), 0, ['content_type' => new class {
        public function __toString(): string { throw new RuntimeException('conversion failed'); }
    }]);
} catch (RuntimeException $e) { echo $e->getMessage(), PHP_EOL; }
var_dump($q->get());
?>
--EXPECT--
conversion failed
NULL
