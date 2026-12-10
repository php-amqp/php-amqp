--TEST--
Header encoding preserves references and signed keys and validates wire lengths
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (!getenv("PHP_AMQP_HOST")) print "skip PHP_AMQP_HOST environment variable is not set";
?>
--FILE--
<?php
$cnn = new AMQPConnection(['host' => getenv('PHP_AMQP_HOST')]);
$cnn->connect();
$ch = new AMQP\Channel($cnn);
$q = new AMQP\Queue($ch);
$q->setFlags(AMQP\QueueFlags::EXCLUSIVE | AMQP\QueueFlags::AUTODELETE);
$q->declareQueue();
$ex = new AMQP\Exchange($ch);
$value = 'team';
$ex->publish('fields', $q->getName(), 0, ['headers' => ['alias' => &$value, 'mixed' => [-1 => 42, 'x' => 3]]]);
$headers = $q->get(AMQP\ConsumeFlags::AUTOACK)->getHeaders();
var_dump($headers['alias'], $headers['mixed']['-1']);
foreach ([str_repeat('k', 256), "a\0b"] as $key) {
    try { $ex->publish('bad key', $q->getName(), 0, ['headers' => [$key => 1]]); }
    catch (AMQP\Exception $e) { echo "rejected\n"; }
}
var_dump($q->get(AMQP\ConsumeFlags::AUTOACK));
?>
--EXPECT--
string(4) "team"
int(42)
rejected
rejected
NULL
