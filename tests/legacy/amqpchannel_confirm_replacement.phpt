--TEST--
A confirm callback can replace itself for the next acknowledgement
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (!getenv("PHP_AMQP_HOST")) print "skip PHP_AMQP_HOST environment variable is not set";
?>
--INI--
amqp.deprecate_aliases=0
error_reporting=E_ALL & ~E_DEPRECATED
--FILE--
<?php
$cnn = new AMQPConnection(['host' => getenv('PHP_AMQP_HOST')]);
$cnn->connect();
$ch = new AMQPChannel($cnn);
$q = new AMQPQueue($ch);
$q->setFlags(AMQP_EXCLUSIVE | AMQP_AUTODELETE);
$q->declareQueue();
$ex = new AMQPExchange($ch);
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
