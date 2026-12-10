--TEST--
AMQPQueue/AMQPExchange::setArgument() overwrites existing arguments and does not modify previously returned arrays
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

foreach ([new AMQPQueue($ch), new AMQPExchange($ch)] as $obj) {
    echo get_class($obj), "\n";

    $obj->setArgument('key', 'first');
    $obj->setArgument('key', 'second');
    var_dump($obj->getArgument('key'));

    $copy = $obj->getArguments();
    $obj->setArgument('other', 'value');
    $obj->removeArgument('key');
    var_dump($copy);
    var_dump($obj->getArguments());
}

echo "Without constructor\n";
foreach ([AMQPQueue::class, AMQPExchange::class] as $class) {
    $obj = (new ReflectionClass($class))->newInstanceWithoutConstructor();
    $obj->setArgument('key', 'value');
    $obj->removeArgument('key');
    var_dump($obj->getArguments());
}
?>
==DONE==
--EXPECT--
AMQPQueue
string(6) "second"
array(1) {
  ["key"]=>
  string(6) "second"
}
array(1) {
  ["other"]=>
  string(5) "value"
}
AMQPExchange
string(6) "second"
array(1) {
  ["key"]=>
  string(6) "second"
}
array(1) {
  ["other"]=>
  string(5) "value"
}
Without constructor
array(0) {
}
array(0) {
}
==DONE==
