--TEST--
Publish and disconnect preserve the calling thread signal policy
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (!getenv("PHP_AMQP_HOST")) print "skip PHP_AMQP_HOST environment variable is not set";
elseif (!function_exists("pcntl_sigprocmask") || !function_exists("pcntl_signal_get_handler")) print "skip pcntl required";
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
