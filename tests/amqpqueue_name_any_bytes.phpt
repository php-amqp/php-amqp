--TEST--
AMQPQueue - queue names with control characters and NUL bytes are used as they are
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (!getenv("PHP_AMQP_HOST")) print "skip PHP_AMQP_HOST environment variable is not set";
?>
--FILE--
<?php
$cnn = new AMQPConnection();
$cnn->setHost(getenv('PHP_AMQP_HOST'));
$cnn->connect();
$ch = new AMQPChannel($cnn);

$ex = new AMQPExchange($ch);
$ex->setName('exchange-' . bin2hex(random_bytes(8)));
$ex->setType(AMQP_EX_TYPE_FANOUT);
$ex->declareExchange();

foreach (["control\x01\x1f\x7f", "nul\0byte"] as $prefix) {
    $name = $prefix . bin2hex(random_bytes(8));

    $q = new AMQPQueue($ch);
    $q->setName($name);
    $q->declareQueue();
    var_dump($q->getName() === $name);

    $q->bind($ex->getName());
    $ex->publish('first');
    $ex->publish('second');
    echo $q->get(AMQP_AUTOACK)->getBody(), PHP_EOL;
    var_dump($q->purge());

    $q->consume(null, AMQP_AUTOACK, 'consumer');
    $q->cancel('consumer');

    $q->unbind($ex->getName());
    var_dump($q->delete());
}

$ex->delete();
?>
--EXPECT--
bool(true)
first
int(1)
int(0)
bool(true)
first
int(1)
int(0)
