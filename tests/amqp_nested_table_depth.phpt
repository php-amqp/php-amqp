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
$c = (new AMQP\ConnectionPool())->connect(AMQP\ConnectionInfo::create(['host' => getenv('PHP_AMQP_HOST'), 'readTimeout' => 3]));
$ch = new AMQP\Channel($c);
$q = new AMQP\Queue($ch);
$q->setFlags(AMQP\Flags\Exclusive::Flag);
$q->declareQueue();
$x = new AMQP\Exchange($ch);
$table = new AMQP\Values\HeaderTable(['a' => ['b' => 1]]);
var_dump(AMQP\Values\HeaderTable::decode($table->encode()) == $table);
foreach ([['a' => [1]], ['a' => ['b' => 1]], ['a' => ['b' => [1]]]] as $headers) {
    try {
        $x->publish('ok', $q->getName(), AMQP\Flags\None::Flag, ['headers' => $headers]);
        var_dump($q->get(AMQP\Flags\AutoAck::Flag)->getHeaders() === $headers);
    } catch (AMQP\Exceptions\Exception $e) {
        echo $e->getMessage(), PHP_EOL;
    }
}
?>
--EXPECT--
bool(true)
bool(true)
bool(true)
Maximum serialization depth of 2 reached while serializing value
