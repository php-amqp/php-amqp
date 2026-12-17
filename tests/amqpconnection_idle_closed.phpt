--TEST--
Persistent checkout replaces an idle connection closed by the broker
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (!getenv("PHP_AMQP_HOST")) print "skip PHP_AMQP_HOST environment variable is not set";
elseif (getenv('SKIP_SLOW_TESTS')) echo 'skip slow test';
?>
--FILE--
<?php
$options = ['host' => getenv('PHP_AMQP_HOST'), 'heartbeat' => 1, 'read_timeout' => 3];
$c = new AMQPConnection($options);
$c->pconnect();
unset($c);
sleep(6);
$c = new AMQPConnection($options);
$c->pconnect();
$ch = new AMQPChannel($c);
var_dump($ch->isConnected());
$c->pdisconnect();
?>
--EXPECT--
bool(true)
