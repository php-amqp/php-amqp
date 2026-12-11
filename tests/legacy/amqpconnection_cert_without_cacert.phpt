--TEST--
AMQPConnection - TLS client cert/key without cacert is rejected instead of falling back to plaintext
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
$cnn->setHost(getenv('PHP_AMQP_HOST'));
$cnn->setCert('/nonexistent/client.pem');
$cnn->setKey('/nonexistent/client.key');

try {
    $cnn->connect();
    echo "no exception\n";
} catch (AMQPConnectionException $e) {
    echo get_class($e), ': ', $e->getMessage(), "\n";
}
?>
--EXPECT--
AMQP\Exceptions\ConnectionException: Socket error: a TLS client certificate or key was configured without a CA certificate (cacert or default_ca); refusing to fall back to an unencrypted connection.
