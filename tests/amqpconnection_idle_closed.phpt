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
$info = AMQP\ConnectionInfo::create([
    'host' => getenv('PHP_AMQP_HOST'),
    'heartbeatInterval' => 1,
    'readTimeout' => 3,
    'persistent' => true,
]);
$pool = new AMQP\ConnectionPool();
$idle = $pool->connect($info);
unset($idle, $pool);
$pool = new AMQP\ConnectionPool();
$other = $info->connectionName('checked-out');
$checkedOut = $pool->connect($other);
sleep(6);
foreach ([$info, $other] as $settings) {
    $connection = $pool->connect($settings);
    $channel = new AMQP\Channel($connection);
    var_dump($channel->isConnected());
    $pool->disconnect($connection);
}
var_dump($checkedOut->isConnected());
?>
--EXPECT--
bool(true)
bool(true)
bool(false)
