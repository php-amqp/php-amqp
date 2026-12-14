--TEST--
A confirm callback can replace itself for the next acknowledgement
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
$ch->confirmSelect();
$ch->setConfirmCallback(function ($tag) use ($ch) {
    echo 'first ', $tag, PHP_EOL;
    $ch->setConfirmCallback(function ($tag) { echo 'second ', $tag, PHP_EOL; return false; });
    return false;
});
foreach (['one', 'two'] as $body) {
    $ex->publish($body, $q->getName());
    $ch->waitForConfirm(2);
}
?>
--EXPECT--
first 1
second 2
