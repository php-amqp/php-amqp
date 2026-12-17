--TEST--
Direct bindings use the entire routing key for bind and unbind
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (!getenv("PHP_AMQP_HOST")) print "skip PHP_AMQP_HOST environment variable is not set";
?>
--FILE--
<?php
$c = (new AMQP\ConnectionPool())->connect(AMQP\ConnectionInfo::create(['host' => getenv('PHP_AMQP_HOST'), 'readTimeout' => 3]));
$ch = new AMQP\Channel($c);
$q = new AMQP\Queue($ch);
$q->setFlags(AMQP\Flags\Exclusive::Flag);
$q->declareQueue();
$x = new AMQP\Exchange($ch);
$x->setName('binary-' . bin2hex(random_bytes(12)));
$x->setType(AMQP\ExchangeType::Direct);
$x->declareExchange();
try {
    $q->bind($x->getName(), "key\0suffix");
    $x->publish('full', "key\0suffix");
    $x->publish('prefix', 'key');
    echo $q->get(AMQP\Flags\AutoAck::Flag)->getBody(), PHP_EOL;
    $q->unbind($x->getName(), "key\0suffix");
    $x->publish('after unbind', "key\0suffix");
    var_dump($q->get(AMQP\Flags\AutoAck::Flag));
} finally {
    $x->delete();
}
?>
--EXPECT--
full
NULL
