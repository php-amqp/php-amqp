--TEST--
Direct bindings use the entire routing key for bind and unbind
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (!getenv("PHP_AMQP_HOST")) print "skip PHP_AMQP_HOST environment variable is not set";
?>
--FILE--
<?php
$c = new AMQPConnection(['host' => getenv('PHP_AMQP_HOST'), 'read_timeout' => 3]);
$c->connect();
$ch = new AMQPChannel($c);
$q = new AMQPQueue($ch);
$q->setFlags(AMQP_EXCLUSIVE);
$q->declareQueue();
$x = new AMQPExchange($ch);
$x->setName('binary-' . bin2hex(random_bytes(12)));
$x->setType(AMQP_EX_TYPE_DIRECT);
$x->declareExchange();
try {
    $q->bind($x->getName(), "key\0suffix");
    $x->publish('full', "key\0suffix");
    $x->publish('prefix', 'key');
    echo $q->get(AMQP_AUTOACK)->getBody(), PHP_EOL;
    $q->unbind($x->getName(), "key\0suffix");
    $x->publish('after unbind', "key\0suffix");
    var_dump($q->get(AMQP_AUTOACK));
} finally {
    $x->delete();
}
?>
--EXPECT--
full
NULL
