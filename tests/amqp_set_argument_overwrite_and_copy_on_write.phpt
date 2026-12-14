--TEST--
AMQPQueue/AMQPExchange::setArgument() overwrites existing arguments and does not modify previously returned arrays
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
$ch = new AMQP\Channel($cnn);

foreach ([new AMQP\Queue($ch), new AMQP\Exchange($ch)] as $obj) {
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
foreach ([AMQP\Queue::class, AMQP\Exchange::class] as $class) {
    $obj = (new ReflectionClass($class))->newInstanceWithoutConstructor();
    $obj->setArgument('key', 'value');
    $obj->removeArgument('key');
    var_dump($obj->getArguments());
}
?>
==DONE==
--EXPECT--
AMQP\Queue
string(6) "second"
array(1) {
  ["key"]=>
  string(6) "second"
}
array(1) {
  ["other"]=>
  string(5) "value"
}
AMQP\Exchange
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
