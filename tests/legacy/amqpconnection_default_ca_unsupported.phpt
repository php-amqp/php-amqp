--TEST--
AMQPConnection - default CA certificates are rejected with librabbitmq older than 0.14.0
--SKIPIF--
<?php
require __DIR__ . "/_test_helpers.php.inc";
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (!getenv("PHP_AMQP_HOST")) print "skip PHP_AMQP_HOST environment variable is not set";
elseif (version_compare(librabbitmq_version(), "0.14.0", ">=")) print "skip librabbitmq older than 0.14.0 required";
?>
--INI--
amqp.deprecate_aliases=0
error_reporting=E_ALL & ~E_DEPRECATED
--FILE--
<?php
$cnn = new AMQPConnection(['host' => getenv('PHP_AMQP_HOST'), 'default_ca' => true]);
try {
    $cnn->connect();
    echo "connected", PHP_EOL;
} catch (AMQPConnectionException $e) {
    echo get_class($e), ': ', $e->getMessage(), PHP_EOL;
}
?>
--EXPECT--
AMQP\Exceptions\ConnectionException: Socket error: using the default CA certificates requires librabbitmq 0.14.0 or later.
