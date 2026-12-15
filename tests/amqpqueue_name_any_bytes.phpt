--TEST--
AMQPQueue - queue names with control characters and NUL bytes are used as they are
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

$default = new AMQP\Exchange($ch);

$ex = new AMQP\Exchange($ch);
$ex->setName('exchange-' . bin2hex(random_bytes(8)));
$ex->setType(AMQP\ExchangeType::Fanout->value);
$ex->declareExchange();

foreach (["\x01\x1f\x7f", "\0suffix"] as $suffix) {
    // A queue named like the name cut off at the special bytes must not receive anything
    $prefix = 'queue-' . bin2hex(random_bytes(8));
    $decoy = new AMQP\Queue($ch);
    $decoy->setName($prefix);
    $decoy->setFlags(AMQP\Flags\Exclusive::Flag);
    $decoy->declareQueue();

    // Exclusive without auto-delete, so the queue outlives its consumer
    $q = new AMQP\Queue($ch);
    $q->setName($prefix . $suffix);
    $q->setFlags(AMQP\Flags\Exclusive::Flag);
    $q->declareQueue();
    var_dump($q->getName() === $prefix . $suffix);

    // The default exchange routes by the full name
    $default->publish('direct', $q->getName());
    echo $q->get(AMQP\Flags\AutoAck::Flag)->getBody(), PHP_EOL;

    $q->bind($ex->getName());
    $ex->publish('first');
    $ex->publish('second');
    echo $q->get(AMQP\Flags\AutoAck::Flag)->getBody(), PHP_EOL;
    var_dump($q->purge());

    $q->consume(null, AMQP\Flags\AutoAck::Flag, 'consumer');
    $q->cancel('consumer');

    $q->unbind($ex->getName());
    $ex->publish('after unbind');
    var_dump($q->get());

    $q->bind($ex->getName());
    $ex->publish('before delete');
    var_dump($q->delete());

    var_dump($decoy->get());
    $decoy->delete();
}

$ex->delete();
?>
--EXPECT--
bool(true)
direct
first
int(1)
NULL
int(1)
NULL
bool(true)
direct
first
int(1)
NULL
int(1)
NULL
