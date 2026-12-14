--TEST--
AMQP\Queue accepts a restored flag set and returns the shared combination
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (!getenv("PHP_AMQP_HOST")) print "skip PHP_AMQP_HOST environment variable is not set";
?>
--FILE--
<?php
use AMQP\Flags\{Durable, Exclusive};

$pool = new AMQP\ConnectionPool();
$connection = $pool->connect(AMQP\ConnectionInfo::create(['host' => getenv('PHP_AMQP_HOST')]));
$queue = new AMQP\Queue(new AMQP\Channel($connection));
$flags = Durable::Flag | Exclusive::Flag;
$queue->setFlags(unserialize(serialize($flags)));
var_dump($queue->getFlags() === $flags);
$queue->setFlags($queue->getFlags() & unserialize(serialize(~Exclusive::Flag)));
var_dump($queue->getFlags() === Durable::Flag);
?>
--EXPECT--
bool(true)
bool(true)
