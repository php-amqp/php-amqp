--TEST--
Tables and arrays count one level per nested field
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (!getenv("PHP_AMQP_HOST")) print "skip PHP_AMQP_HOST environment variable is not set";
?>
--INI--
amqp.serialization_depth=2
--FILE--
<?php
$c = new AMQPConnection(['host' => getenv('PHP_AMQP_HOST'), 'read_timeout' => 3]);
$c->connect();
$ch = new AMQPChannel($c);
$q = new AMQPQueue($ch);
$q->setFlags(AMQP_EXCLUSIVE);
$q->declareQueue();
$x = new AMQPExchange($ch);
foreach ([['a' => [1]], ['a' => ['b' => 1]], ['a' => ['b' => [1]]]] as $headers) {
    try {
        $x->publish('ok', $q->getName(), AMQP_NOPARAM, ['headers' => $headers]);
        var_dump($q->get(AMQP_AUTOACK)->getHeaders() === $headers);
    } catch (AMQPException $e) {
        echo $e->getMessage(), PHP_EOL;
    }
}
?>
--EXPECT--
bool(true)
bool(true)
Maximum serialization depth of 2 reached while serializing value
