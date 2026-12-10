--TEST--
AMQPConnection::setVerify() and AMQPConnection::preconnect()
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
$cnn = new AMQPConnection();
var_dump($cnn->getVerify());
$cnn->setVerify(false);
var_dump($cnn->getVerify());
$cnn->setVerify(true);
var_dump($cnn->getVerify());

$cnn->setHost(getenv('PHP_AMQP_HOST'));

// Not connected yet: preconnect() opens a persistent connection
$cnn->preconnect();
var_dump($cnn->isConnected(), $cnn->isPersistent());

$cnn->preconnect();
var_dump($cnn->isConnected(), $cnn->isPersistent());
$cnn->pdisconnect();

$cnn = new AMQPConnection();
$cnn->setHost(getenv('PHP_AMQP_HOST'));
$cnn->connect();
try {
    $cnn->preconnect();
} catch (AMQPException $e) {
    echo get_class($e), ': ', $e->getMessage(), PHP_EOL;
}
var_dump($cnn->isConnected(), $cnn->isPersistent());
?>
--EXPECT--
bool(true)
bool(false)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
AMQP\Exceptions\ConnectionException: Attempted to reconnect a persistent connection while a transient connection is established. Call 'reconnect' instead
bool(true)
bool(false)
