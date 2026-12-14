--TEST--
Header encoding preserves references and signed keys and validates wire lengths
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (!getenv("PHP_AMQP_HOST")) print "skip PHP_AMQP_HOST environment variable is not set";
?>
--INI--
auto_prepend_file={PWD}/_legacy_connection.php.inc
--FILE--
<?php
$cnn = new AMQPConnection(['host' => getenv('PHP_AMQP_HOST')]);
$cnn->connect();
$ch = new AMQP\Channel($cnn);
$q = new AMQP\Queue($ch);
$q->setFlags(AMQP\Flags\Exclusive::Flag | AMQP\Flags\AutoDelete::Flag);
$q->declareQueue();
$ex = new AMQP\Exchange($ch);
$value = 'team';
$ex->publish('fields', $q->getName(), AMQP\Flags\None::Flag, ['headers' => ['alias' => &$value, 'mixed' => [-1 => 42, 'x' => 3]]]);
$headers = $q->get(AMQP\Flags\AutoAck::Flag)->getHeaders();
var_dump($headers['alias'], $headers['mixed']['-1']);
foreach ([str_repeat('k', 256), "a\0b"] as $key) {
    try { $ex->publish('bad key', $q->getName(), AMQP\Flags\None::Flag, ['headers' => [$key => 1]]); }
    catch (AMQP\Exceptions\Exception $e) { echo "rejected\n"; }
}
var_dump($q->get(AMQP\Flags\AutoAck::Flag));
?>
--EXPECT--
string(4) "team"
int(42)
rejected
rejected
NULL
