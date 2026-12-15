--TEST--
Publish preserves a property conversion exception and leaves the queue empty
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (!getenv("PHP_AMQP_HOST")) print "skip PHP_AMQP_HOST environment variable is not set";
?>
--INI--
auto_prepend_file={PWD}/_legacy_connection.php.inc
--FILE--
<?php
$cnn = new AMQPConnection(['host' => getenv('PHP_AMQP_HOST')]);
$cnn->connect();
$ch = new AMQP\Channel($cnn);
$q = new AMQP\Queue($ch);
$q->setFlags(AMQP\Flags\Exclusive::Flag | AMQP\Flags\AutoDelete::Flag);
$q->declareQueue();
$ex = new AMQP\Exchange($ch);
try {
    $ex->publish('body', $q->getName(), AMQP\Flags\None::Flag, ['content_type' => new class {
        public function __toString(): string { throw new RuntimeException('conversion failed'); }
    }]);
} catch (RuntimeException $e) { echo $e->getMessage(), PHP_EOL; }
var_dump($q->get());
?>
--EXPECT--
conversion failed
NULL
