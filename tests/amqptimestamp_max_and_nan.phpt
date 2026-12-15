--TEST--
AMQPTimestamp rejects NAN and AMQPTimestamp::MAX survives serialization
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (!getenv("PHP_AMQP_HOST")) print "skip PHP_AMQP_HOST environment variable is not set";
?>
--INI--
auto_prepend_file={PWD}/_legacy_connection.php.inc
--FILE--
<?php
try {
    new AMQP\Values\Timestamp(NAN);
} catch (AMQP\Exceptions\ValueException $e) {
    echo get_class($e), ": ", $e->getMessage(), "\n";
}

$cnn = new AMQPConnection();
$cnn->setHost(getenv('PHP_AMQP_HOST'));
$cnn->connect();
$ch = new AMQP\Channel($cnn);

$q = new AMQP\Queue($ch);
$q->setName('test.queue.' . bin2hex(random_bytes(32)));
$q->setFlags(AMQP\Flags\AutoDelete::Flag);
$q->declareQueue();

(new AMQP\Exchange($ch))->publish('message', $q->getName(), AMQP\Flags\None::Flag, ['headers' => ['max' => new AMQP\Values\Timestamp(AMQP\Values\Timestamp::MAX)]]);
usleep(100000);
var_dump($q->get(AMQP\Flags\AutoAck::Flag)->getHeader('max')->getTimestamp() === '18446744073709551615');
?>
==DONE==
--EXPECT--
AMQP\Exceptions\ValueException: The timestamp parameter must be a number.
bool(true)
==DONE==
