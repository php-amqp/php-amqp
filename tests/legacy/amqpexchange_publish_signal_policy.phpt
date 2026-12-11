--TEST--
Publish and disconnect preserve the calling thread signal policy
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (!getenv("PHP_AMQP_HOST")) print "skip PHP_AMQP_HOST environment variable is not set";
elseif (!function_exists("pcntl_sigprocmask") || !function_exists("pcntl_signal_get_handler")) print "skip pcntl required";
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
$handler = function () {};
pcntl_signal(SIGPIPE, $handler);
pcntl_sigprocmask(SIG_BLOCK, [SIGPIPE], $saved);
$ex->publish('message', $q->getName());
$cnn->disconnect();
pcntl_sigprocmask(SIG_BLOCK, [SIGPIPE], $after);
var_dump(in_array(SIGPIPE, $after, true), pcntl_signal_get_handler(SIGPIPE) === $handler);
if (!in_array(SIGPIPE, $saved, true)) { pcntl_sigprocmask(SIG_UNBLOCK, [SIGPIPE]); }
?>
--EXPECT--
bool(true)
bool(true)
